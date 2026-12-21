@props(['title'])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    {{ $head ?? '' }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 text-stone-900">
    <a class="sr-only focus:not-sr-only" href="#content">İçeriğe geç</a>
    <header class="border-b border-stone-200 bg-white">
        <nav aria-label="Ana menü" class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-4 px-5 py-5">
            <a href="{{ route('home') }}" class="font-semibold">Ana sayfa</a>
            <div class="flex flex-wrap items-center gap-5">
                <a href="{{ route('catalog.index') }}">Ürünler</a>
                <a href="{{ route('cart.show') }}">Sepet</a>
                @auth
                    <a href="{{ route('account') }}">Hesabım</a>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="underline underline-offset-4">Çıkış</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Giriş</a>
                    @if (\App\Domain\Store\StoreSettings::current()->registration_enabled)
                    <a href="{{ route('register') }}">Kayıt</a>
                    @endif
                @endauth
            </div>
        </nav>
    </header>
    <main id="content" class="mx-auto max-w-5xl px-5 py-10 sm:py-16">
        @if (session('notice'))
            <p role="status" class="mb-6 rounded-lg bg-teal-50 p-4 text-teal-950">{{ session('notice') }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert" class="mb-6 list-disc rounded-lg bg-red-50 py-4 pr-4 pl-9 text-red-900">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
