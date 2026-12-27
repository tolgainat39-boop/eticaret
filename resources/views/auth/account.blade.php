<x-layout title="Hesabım">
    <section class="mx-auto max-w-md space-y-6">
        <h1 class="text-3xl font-semibold">Hesabım</h1>
        <p>{{ $user->name }} · {{ $user->email }}</p>
        <p><a class="store-ink underline underline-offset-4" href="{{ route('checkout.history') }}">Siparişlerim</a></p>
        @unless ($user->hasVerifiedEmail())
            <a class="underline underline-offset-4" href="{{ route('verification.notice') }}">E-postayı doğrula</a>
        @endunless
        @if ($user->isStaff())
            <div class="space-y-4 border-t border-stone-300 pt-5">
                <h2 class="text-xl font-semibold">İki adımlı doğrulama</h2>
                @if ($user->hasEnabledTwoFactorAuthentication())
                    <p>İki adımlı doğrulama etkin. İlk etkinleştirmeden sonra çıkış yapıp tekrar giriş yapın.</p>
                    <a class="underline underline-offset-4" href="{{ route('admin.home') }}">Mağaza yönetimi</a>
                    @if ($hasTwoFactorProof && session('auth.password_confirmed_at') && time() - session('auth.password_confirmed_at') < config('auth.password_timeout'))
                        <details>
                            <summary class="cursor-pointer">Kurtarma kodları</summary>
                            <ul class="mt-2 grid grid-cols-2 gap-1 font-mono text-sm">
                                @foreach ($user->recoveryCodes() as $code)
                                    <li>{{ $code }}</li>
                                @endforeach
                            </ul>
                            <form class="mt-4" method="post" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                                @csrf
                                <x-submit>Kurtarma kodlarını yenile</x-submit>
                            </form>
                        </details>
                    @endif
                @elseif ($user->two_factor_secret && session('auth.password_confirmed_at') && time() - session('auth.password_confirmed_at') < config('auth.password_timeout'))
                    <p>QR kodunu doğrulama uygulamanızla tarayın. Kurtarma kodlarınızı güvenli bir yerde saklayın.</p>
                    <div class="w-fit bg-white p-3" role="img" aria-label="Doğrulama uygulamasına ekleme QR kodu">{!! $user->twoFactorQrCodeSvg() !!}</div>
                    <p>Kurulum anahtarı <code class="break-all">{{ \Laravel\Fortify\Fortify::currentEncrypter()->decrypt($user->two_factor_secret) }}</code></p>
                    <ul class="grid grid-cols-2 gap-1 font-mono text-sm">
                        @foreach ($user->recoveryCodes() as $code)
                            <li>{{ $code }}</li>
                        @endforeach
                    </ul>
                    <form class="grid gap-4" method="post" action="{{ route('two-factor.confirm') }}">
                        @csrf
                        <x-field name="code" label="Doğrulama kodu" autocomplete="one-time-code" inputmode="numeric" required />
                        <x-submit>Etkinleştirmeyi onayla</x-submit>
                    </form>
                @else
                    <form method="post" action="{{ route('two-factor.enable') }}">
                        @csrf
                        <x-submit>İki adımlı doğrulamayı kur</x-submit>
                    </form>
                @endif
            </div>
        @endif
    </section>
</x-layout>
