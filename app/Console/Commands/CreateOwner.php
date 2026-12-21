<?php

namespace App\Console\Commands;

use App\Domain\Store\StoreSettings;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateOwner extends Command
{
    protected $signature = 'store:create-owner {email}';

    protected $description = 'Create the first store owner interactively';

    public function handle(): int
    {
        if (! $this->input->isInteractive() || User::query()->where('role', 'owner')->exists()) {
            $this->error('İşlem etkileşimli bir oturum gerektirir ve yalnız ilk sahip için kullanılabilir.');

            return self::FAILURE;
        }

        $data = [
            'name' => $this->ask('Sahibin adı'),
            'email' => Str::lower((string) $this->argument('email')),
            'password' => $this->secret('Parola'),
            'password_confirmation' => $this->secret('Parolayı doğrulayın'),
        ];
        $validation = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'max:64', Password::min(14)],
        ]);
        if ($validation->fails()) {
            foreach ($validation->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $created = DB::transaction(function () use ($validation) {
            StoreSettings::query()->lockForUpdate()->findOrFail(1);
            if (User::query()->where('role', 'owner')->exists()) {
                return false;
            }

            $owner = new User($validation->validated());
            $owner->forceFill(['role' => 'owner'])->saveOrFail();
            DB::table('audit_logs')->insert([
                'user_id' => $owner->id, 'event' => 'owner.created', 'created_at' => now(),
            ]);

            return true;
        });

        $created
            ? $this->info('Sahip hesabı oluşturuldu. Girişten sonra e-postayı ve iki adımlı doğrulamayı onaylayın.')
            : $this->error('Sahip hesabı zaten oluşturulmuş.');

        return $created ? self::SUCCESS : self::FAILURE;
    }
}
