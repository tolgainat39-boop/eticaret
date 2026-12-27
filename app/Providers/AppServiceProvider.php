<?php

namespace App\Providers;

use App\Domain\Identity\Permission;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => $user->hasPermission($permission));
        }

        VerifyEmail::toMailUsing(fn ($notifiable, string $url) => (new MailMessage)
            ->subject('E-posta adresinizi doğrulayın')
            ->greeting('Merhaba')
            ->line('Mağaza hesabınız için e-posta adresinizi doğrulayın.')
            ->action('E-postayı doğrula', $url)
            ->line('Bu isteği siz yapmadıysanız mesajı yok sayabilirsiniz.'));

        ResetPassword::toMailUsing(fn ($notifiable, string $token) => (new MailMessage)
            ->subject('Parolanızı sıfırlayın')
            ->greeting('Merhaba')
            ->line('Mağaza hesabınızda yeni bir parola belirlemek için bağlantıyı açın.')
            ->action('Parolayı sıfırla', route('password.reset', [
                'token' => $token, 'email' => $notifiable->getEmailForPasswordReset(),
            ]))
            ->line('Bu isteği siz yapmadıysanız mesajı yok sayabilirsiniz.'));
    }
}
