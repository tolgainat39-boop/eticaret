<x-layout :title="$title" :store="$store">
    <article class="store-card mx-auto max-w-3xl rounded-2xl border bg-white p-6 sm:p-10">
        <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">{{ $title }}</h1>
        <div class="mt-6 whitespace-pre-wrap leading-relaxed [overflow-wrap:anywhere]">{{ $content }}</div>
    </article>
</x-layout>
