<x-layout title="E-postayı doğrula">
    <section class="mx-auto max-w-md space-y-5">
        <h1 class="text-3xl font-semibold">E-postayı doğrula</h1>
        <p>{{ auth()->user()->email }} adresine gönderilen doğrulama bağlantısını açın.</p>
        @if (session('status') === 'verification-link-sent')
            <p role="status">Doğrulama bağlantısı gönderildi.</p>
        @endif
        <form method="post" action="{{ route('verification.send') }}">
            @csrf
            <x-submit>Doğrulama bağlantısını gönder</x-submit>
        </form>
    </section>
</x-layout>
