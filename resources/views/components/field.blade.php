@props(['name', 'label', 'type' => 'text', 'value' => null])
<label class="grid gap-1.5 font-medium" for="{{ $name }}">
    {{ $label }}
    <input name="{{ $name }}" id="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        {{ $attributes->class('w-full rounded-lg border border-stone-400 bg-white px-3 py-2 focus-visible:outline-2 focus-visible:outline-teal-800') }}>
</label>
