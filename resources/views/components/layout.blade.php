@props(['title', 'store' => null])
@php($identity = $store ?? \App\Domain\Store\StoreSettings::current())
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $identity->pageTitle($title) }}</title>
    @if ($icon = $identity->faviconUrl())
        <link rel="icon" type="image/png" href="{{ $icon }}">
    @endif
    {{ $head ?? '' }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-palette="{{ $identity->color_palette }}" class="flex min-h-screen flex-col bg-stone-50 text-stone-950">
    <a class="sr-only focus:not-sr-only" href="#content">İçeriğe geç</a>
    @if ($identity->announcement && !request()->routeIs('admin.*'))
        <p class="store-announcement px-5 py-2.5 text-center text-sm font-semibold">{{ $identity->announcement }}</p>
    @endif
    <header class="border-b border-stone-200 bg-white">
        <nav aria-label="Ana menü" class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-5 py-4">
            <a href="{{ route('home') }}" aria-label="{{ $identity->name }} ana sayfa" class="flex min-w-0 items-center gap-3 font-bold tracking-tight">
                @if ($logo = $identity->logoUrl())
                    <img class="max-h-12 max-w-32 object-contain" src="{{ $logo }}" alt="">
                @else
                    <span aria-hidden="true" class="store-mark h-8 w-8 shrink-0 rounded-lg"></span>
                @endif
                <span class="break-words text-xl">{{ $identity->name }}</span>
            </a>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-semibold">
                <a class="store-nav-link" href="{{ route('catalog.index') }}" @if(request()->routeIs('catalog.*')) aria-current="page" @endif>Ürünler</a>
                <a class="store-nav-link" href="{{ route('store.contact') }}" @if(request()->routeIs('store.contact')) aria-current="page" @endif>İletişim</a>
                @auth
                    <a class="store-nav-link" href="{{ route('account') }}">Hesabım</a>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="store-nav-link">Çıkış</button>
                    </form>
                @else
                    <a class="store-nav-link" href="{{ route('login') }}">Giriş</a>
                    @if ($identity->registration_enabled)
                        <a class="store-nav-link" href="{{ route('register') }}">Kayıt</a>
                    @endif
                @endauth
                <a class="store-pill rounded-full px-4 py-2" href="{{ route('cart.show') }}">Sepet</a>
            </div>
        </nav>
    </header>
    <main id="content" class="mx-auto w-full max-w-6xl flex-1 px-5 py-8 sm:py-12">
        @if (session('notice'))
            <p role="status" class="mb-6 rounded-xl bg-teal-50 p-4 text-teal-950">{{ session('notice') }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert" class="mb-6 list-disc rounded-xl bg-red-50 py-4 pr-4 pl-9 text-red-900">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        {{ $slot }}
    </main>
    <footer class="store-footer px-5 py-7">
        <div class="mx-auto flex max-w-6xl flex-wrap items-start justify-between gap-5 text-sm">
            <p class="font-semibold">{{ $identity->company_name ?: $identity->name }}</p>
            <div class="flex flex-wrap gap-x-5 gap-y-2">
                <a class="underline underline-offset-4" href="{{ route('store.contact') }}">Firma ve iletişim bilgileri</a>
                @foreach ($identity::POLICIES as $slug => $policy)
                    @if (filled($identity->getAttribute($policy['field'])))
                        <a class="underline underline-offset-4" href="{{ route('store.policy', $slug) }}">{{ $policy['title'] }}</a>
                    @endif
                @endforeach
                @if ($identity->contact_email)
                    <a class="break-all underline underline-offset-4" href="mailto:{{ $identity->contact_email }}">{{ $identity->contact_email }}</a>
                @endif
            </div>
        </div>
    </footer>
</body>
</html>
