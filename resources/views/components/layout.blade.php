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
    <x-store-header :identity="$identity" />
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
