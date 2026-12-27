<?php

namespace App\Domain\Catalog;

use Illuminate\Support\Collection;

class CategoryTree
{
    /** @param Collection<int, Category> $categories */
    public function __construct(private Collection $categories) {}

    public static function load(): self
    {
        return new self(Category::query()->orderBy('name')->orderBy('id')->get()->keyBy('id'));
    }

    /** @return list<Category> */
    public function trail(int $id): array
    {
        $path = [];
        while (($category = $this->categories->get($id)) !== null && ! isset($path[$id])) {
            $path[$id] = $category;
            if ($category->parent_id === null) {
                break;
            }
            $id = $category->parent_id;
        }

        return array_reverse(array_values($path));
    }

    /** @return list<int> */
    public function subtree(int $id): array
    {
        $children = $this->categories->groupBy('parent_id');
        $pending = [$id];
        $found = [];
        while ($pending !== []) {
            $current = array_pop($pending);
            if (isset($found[$current])) {
                continue;
            }

            $found[$current] = true;
            foreach ($children->get($current, []) as $child) {
                $pending[] = $child->id;
            }
        }

        return array_keys($found);
    }

    /** @return list<int> */
    public function matchingSlug(string $slug): array
    {
        $category = $this->categories->firstWhere('slug', $slug);

        return $category === null ? [] : $this->subtree($category->id);
    }

    /** @return Collection<int, Category> */
    public function options(): Collection
    {
        return $this->categories->sortBy(fn (Category $category) => $this->label($category->id));
    }

    public function label(int $id): string
    {
        return implode(' / ', array_map(fn (Category $item) => $item->name, $this->trail($id)));
    }
}
