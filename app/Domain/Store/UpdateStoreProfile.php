<?php

namespace App\Domain\Store;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class UpdateStoreProfile
{
    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, UploadedFile|null>  $uploads
     * @param  list<string>  $remove
     */
    public function execute(array $fields, array $uploads, array $remove, int $actorId): void
    {
        $staged = [];
        $disk = Storage::disk('local');

        try {
            foreach ($uploads as $kind => $file) {
                if ($file === null) {
                    continue;
                }

                $extension = match ($file->getMimeType()) {
                    'image/png' => 'png',
                    'image/jpeg' => 'jpg',
                    'image/webp' => 'webp',
                    default => throw ValidationException::withMessages([$kind => 'Görsel biçimi desteklenmiyor.']),
                };
                $key = Str::lower((string) Str::ulid()).'.'.$extension;
                if ($disk->putFileAs('store-brand', $file, $key) === false) {
                    throw ValidationException::withMessages([$kind => 'Görsel kaydedilemedi. Depolama ayarlarını kontrol edin.']);
                }

                $staged[$kind] = $key;
            }

            $discard = DB::transaction(function () use ($fields, $staged, $remove, $actorId) {
                $store = StoreSettings::query()->lockForUpdate()->findOrFail(1);
                $store->fill($fields);
                $discard = [];

                foreach (array_unique([...array_keys($staged), ...$remove]) as $kind) {
                    $column = $kind.'_key';
                    $oldKey = $store->getAttribute($column);
                    if (is_string($oldKey)) {
                        $discard[] = $oldKey;
                    }
                    $store->setAttribute($column, $staged[$kind] ?? null);
                }

                if ($store->isDirty()) {
                    $changed = array_keys($store->getDirty());
                    $store->saveOrFail();
                    DB::table('audit_logs')->insert([
                        'user_id' => $actorId,
                        'event' => 'store.settings.updated',
                        'context' => json_encode(['fields' => $changed], JSON_THROW_ON_ERROR),
                        'created_at' => now(),
                    ]);
                }

                return $discard;
            });
        } catch (Throwable $error) {
            foreach ($staged as $key) {
                $disk->delete('store-brand/'.$key);
            }

            throw $error;
        }

        foreach ($discard as $key) {
            $disk->delete('store-brand/'.$key);
        }
    }
}
