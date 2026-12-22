@props(['identity'])
@php
    $quantity = app(\App\Domain\Cart\ManageCart::class)->quantity(auth()->user(), request()->session());
    $nav = ['home' => 'Ana sayfa', 'catalog.index' => 'Ürünler', 'store.contact' => 'İletişim'];
    $catalogActive = request()->routeIs('catalog.*');
@endphp
<header class="store-header border-b border-stone-200/80 bg-white">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-5 gap-y-3 px-5 py-4 lg:py-5">
        <a href="{{ route('home') }}" aria-label="{{ $identity->name }} ana sayfa" class="flex min-w-0 max-w-[55%] items-center gap-3 font-bold tracking-tight sm:max-w-xs">
            @if ($logo = $identity->logoUrl())
                <img class="max-h-10 max-w-24 object-contain" src="{{ $logo }}" alt="">
            @else
                <span aria-hidden="true" class="store-mark h-9 w-9 shrink-0 rounded-xl"></span>
            @endif
            <span class="truncate text-lg sm:text-xl">{{ $identity->name }}</span>
        </a>
        <nav aria-label="Ana menü" class="hidden items-center gap-1 md:flex">
            @foreach ($nav as $route => $label)
                <a class="store-header-link" href="{{ route($route) }}" @if(request()->routeIs($route) || ($route === 'catalog.index' && $catalogActive)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-1.5 sm:gap-3">
            <div class="hidden md:block">
                @auth
                    <a class="store-header-link" href="{{ route('account') }}" @if(request()->routeIs('account')) aria-current="page" @endif>Hesabım</a>
                @else
                    <a class="store-header-link" href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>Giriş</a>
                @endauth
            </div>
            <a class="store-cart-link" href="{{ route('cart.show') }}" @if(request()->routeIs('cart.show')) aria-current="page" @endif>
                Sepet
                @if ($quantity > 0)
                    <span aria-label="{{ $quantity }} adet" class="store-cart-count">{{ $quantity }}</span>
                @endif
            </a>
            <details class="store-mobile-menu relative md:hidden">
                <summary class="store-header-link cursor-pointer list-none">Menü</summary>
                <nav aria-label="Mobil ana menü" class="absolute right-0 z-30 mt-2 grid min-w-44 gap-1 rounded-2xl border border-stone-200 bg-white p-2 shadow-xl">
                    @foreach ($nav as $route => $label)
                        <a class="store-header-link" href="{{ route($route) }}" @if(request()->routeIs($route) || ($route === 'catalog.index' && $catalogActive)) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                    @auth
                        <a class="store-header-link" href="{{ route('account') }}">Hesabım</a>
                        <form method="post" action="{{ route('logout') }}">@csrf <button type="submit" class="store-header-link w-full text-left">Çıkış</button></form>
                    @else
                        <a class="store-header-link" href="{{ route('login') }}">Giriş</a>
                        @if ($identity->registration_enabled)
                            <a class="store-header-link" href="{{ route('register') }}">Kayıt</a>
                        @endif
                    @endauth
                </nav>
            </details>
            @auth
                <form class="hidden md:block" method="post" action="{{ route('logout') }}">@csrf <button type="submit" class="store-header-link">Çıkış</button></form>
            @else
                @if ($identity->registration_enabled)
                    <a class="store-header-link hidden md:inline-flex" href="{{ route('register') }}">Kayıt</a>
                @endif
            @endauth
        </div>
        @unless (request()->routeIs('catalog.index', 'admin.*'))
            <form role="search" aria-label="Mağazada ara" method="get" action="{{ route('catalog.index') }}" class="store-header-search flex w-full items-center gap-2 rounded-full px-2 py-1">
                <label class="sr-only" for="store-query">Ürün veya SKU ara</label>
                <input id="store-query" class="min-w-0 flex-1 bg-transparent px-3 py-1.5 text-sm" type="search" name="q" maxlength="100" placeholder="Ürün veya SKU ara">
                <button type="submit" class="store-header-link">Ara</button>
            </form>
        @endunless
    </div>
</header>
