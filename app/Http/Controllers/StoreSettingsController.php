<?php

namespace App\Http\Controllers;

use App\Domain\Store\StoreSettings;
use App\Domain\Store\UpdateStoreProfile;
use App\Http\Requests\UpdateStoreSettings;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StoreSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', ['store' => StoreSettings::current()]);
    }

    public function update(UpdateStoreSettings $request, UpdateStoreProfile $service): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $uploads = [];
        $remove = [];
        foreach (['logo', 'favicon'] as $kind) {
            $file = $request->file($kind);
            if ($file instanceof UploadedFile) {
                $uploads[$kind] = $file;
            }

            if ($request->boolean('remove_'.$kind)) {
                $remove[] = $kind;
            }
        }

        $service->execute(
            $request->safe()->except(['logo', 'favicon', 'remove_logo', 'remove_favicon']),
            $uploads,
            $remove,
            $actor->id,
        );

        return to_route('admin.settings')->with('notice', 'Mağaza ayarları kaydedildi.');
    }

    public function brand(string $kind, string $key): StreamedResponse
    {
        $store = StoreSettings::current();
        $current = $kind === 'logo' ? $store->logo_key : $store->favicon_key;
        abort_unless($key === $current, 404);

        $path = 'store-brand/'.$key;
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $mime = match (pathinfo($key, PATHINFO_EXTENSION)) {
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => abort(404),
        };

        return $disk->response($path, null, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
