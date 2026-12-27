@php
    [$title, $action] = match ($screen) {
        'login' => ['Giriş yap', 'login.store'],
        'register' => ['Hesap oluştur', 'register.store'],
        'forgot' => ['Parola sıfırlama bağlantısı', 'password.email'],
        'reset' => ['Yeni parola belirle', 'password.update'],
        'confirm' => ['Parolanızı doğrulayın', 'password.confirm.store'],
    };
@endphp
<x-layout :title="$title">
    <section class="mx-auto max-w-md">
        <h1 class="mb-6 text-3xl font-semibold tracking-tight">{{ $title }}</h1>
        @if (session('status'))
            <p role="status" class="mb-4">{{ session('status') }}</p>
        @endif
        <form class="grid gap-5" method="post" action="{{ route($action) }}">
            @csrf
            @if ($screen === 'register')
                <x-field name="name" label="Ad soyad" autocomplete="name" maxlength="255" required />
            @endif
            @if ($screen !== 'confirm')
                <x-field name="email" label="E-posta" type="email" autocomplete="email" :value="request()->string('email')->toString()" required />
            @endif
            @if ($screen === 'reset')
                <input type="hidden" name="token" value="{{ $token }}">
            @endif
            @if ($screen !== 'forgot')
                <x-field name="password" label="Parola" type="password"
                    :autocomplete="in_array($screen, ['register', 'reset'], true) ? 'new-password' : 'current-password'" required />
            @endif
            @if (in_array($screen, ['register', 'reset'], true))
                <p class="text-sm text-stone-700">En az 14 karakter kullanın.</p>
                <x-field name="password_confirmation" label="Parola tekrar" type="password" autocomplete="new-password" required />
            @endif
            <x-submit>{{ $title }}</x-submit>
        </form>
        @if ($screen === 'login')
            <a class="mt-5 inline-block underline underline-offset-4" href="{{ route('password.request') }}">Parolamı unuttum</a>
        @endif
    </section>
</x-layout>
