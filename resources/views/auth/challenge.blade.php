<x-layout title="İki adımlı doğrulama">
    <section class="mx-auto max-w-md space-y-6">
        <h1 class="text-3xl font-semibold">İki adımlı doğrulama</h1>
        <form class="grid gap-4" method="post" action="{{ route('two-factor.login.store') }}">
            @csrf
            <x-field name="code" label="Doğrulama kodu" inputmode="numeric" autocomplete="one-time-code" required />
            <x-submit>Kodu doğrula</x-submit>
        </form>
        <details class="border-t border-stone-300 pt-4">
            <summary class="cursor-pointer">Kurtarma kodu kullan</summary>
            <form class="mt-4 grid gap-4" method="post" action="{{ route('two-factor.login.store') }}">
                @csrf
                <x-field name="recovery_code" label="Kurtarma kodu" autocomplete="off" required />
                <x-submit>Kurtarma kodunu doğrula</x-submit>
            </form>
        </details>
    </section>
</x-layout>
