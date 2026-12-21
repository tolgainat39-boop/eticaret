<?php

namespace App\Http\Requests;

use App\Domain\Identity\Permission;
use App\Domain\Store\StoreSettings;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStoreSettings extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasPermission(Permission::UpdateStoreSettings);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:254'],
            'site_title' => ['nullable', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:180'],
            'announcement' => ['nullable', 'string', 'max:160'],
            'intro' => ['nullable', 'string', 'max:2500'],
            'company_name' => ['nullable', 'string', 'max:180'],
            'contact_phone' => ['nullable', 'string', 'max:32', 'regex:/^\+?[0-9][0-9 ()-]{5,30}$/D'],
            'company_address' => ['nullable', 'string', 'max:1500'],
            'tax_office' => ['nullable', 'string', 'max:100'],
            'tax_number' => ['nullable', 'string', 'regex:/^[0-9]{10}$/D'],
            'shipping_policy' => ['nullable', 'string', 'max:16000'],
            'returns_policy' => ['nullable', 'string', 'max:16000'],
            'sales_policy' => ['nullable', 'string', 'max:16000'],
            'privacy_policy' => ['nullable', 'string', 'max:16000'],
            'color_palette' => ['sometimes', 'required', Rule::in(array_keys(StoreSettings::PALETTES))],
            'logo' => ['nullable', 'image', 'mimes:png,jpeg,webp', 'max:2048', 'dimensions:max_width=3200,max_height=2000', 'prohibited_if:remove_logo,1'],
            'favicon' => ['nullable', 'image', 'mimes:png', 'max:256', 'dimensions:ratio=1,max_width=512,max_height=512', 'prohibited_if:remove_favicon,1'],
            'remove_logo' => ['sometimes', 'boolean'],
            'remove_favicon' => ['sometimes', 'boolean'],
            'registration_enabled' => ['sometimes', 'required', 'boolean'],
        ];
    }
}
