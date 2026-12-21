<?php

namespace App\Http\Requests;

use App\Domain\Identity\Permission;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreSettings extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasPermission(Permission::UpdateStoreSettings);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:254'],
            'registration_enabled' => ['sometimes', 'required', 'boolean'],
        ];
    }
}
