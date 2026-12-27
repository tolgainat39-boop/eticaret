@props(['tree', 'category' => null, 'id'])
@php($excluded = $category ? $tree->subtree($category->id) : [])
<div class="grid gap-1">
    <label class="font-medium" for="{{ $id }}">Üst kategori</label>
    <select id="{{ $id }}" name="parent_id" class="rounded-lg border border-stone-400 bg-white px-3 py-2">
        <option value="">Ana kategori</option>
        @foreach ($tree->options() as $option)
            @unless (in_array($option->id, $excluded, true))
                <option value="{{ $option->id }}" @selected($category?->parent_id === $option->id)>{{ $tree->label($option->id) }}</option>
            @endunless
        @endforeach
    </select>
</div>
