<?php

namespace App\Http\Controllers;

use App\Domain\Store\StoreSettings;
use App\Http\Requests\UpdateStoreSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StoreSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', ['store' => StoreSettings::current()]);
    }

    public function update(UpdateStoreSettings $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $store = StoreSettings::query()->lockForUpdate()->findOrFail(1);
            $store->fill($request->validated());

            if ($store->isDirty()) {
                $store->saveOrFail();
                DB::table('audit_logs')->insert([
                    'user_id' => $request->user()?->getAuthIdentifier(),
                    'event' => 'store.settings.updated',
                    'created_at' => now(),
                ]);
            }
        });

        return to_route('admin.settings')->with('notice', 'Mağaza ayarları kaydedildi.');
    }
}
