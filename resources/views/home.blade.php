<x-layout :title="$store->name">
    <h1 class="text-4xl font-semibold tracking-tight sm:text-5xl">{{ $store->name }}</h1>
    @if ($store->contact_email)
        <p class="mt-6">İletişim <a class="underline underline-offset-4" href="mailto:{{ $store->contact_email }}">{{ $store->contact_email }}</a></p>
    @endif
</x-layout>
