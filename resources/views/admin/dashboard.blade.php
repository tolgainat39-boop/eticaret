<x-layout title="Mağaza yönetimi">
    <x-admin-nav />
    <h1 class="text-3xl font-semibold tracking-tight">Mağaza yönetimi</h1>
    <p class="mt-4 text-stone-700">Hesap rolü <strong>{{ \App\Domain\Identity\Role::from(auth()->user()->role)->label() }}</strong></p>
    @unless(auth()->user()->canAny(['view-store-settings', 'manage-team', 'view-catalog', 'view-orders', 'manage-coupons']))
        <p class="mt-4">Bu rol için kullanılabilir bir yönetim ekranı bulunmuyor.</p>
    @endunless
</x-layout>
