<?php

namespace App\Support;

use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Models\Region;
use App\Models\Specialization;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CachedTaxonomy
{
    /**
     * Cache pure primitive arrays (Laravel 13 safe with serializable_classes => false)
     * and return lightweight stdClass collections.
     *
     * @return Collection<int, object>
     */
    public static function regions(): Collection
    {
        $rows = Cache::remember('taxonomy_regions_v2', 3600, function (): array {
            return Region::query()
                ->select(['id', 'name'])
                ->orderBy('name')
                ->toBase()
                ->get()
                ->map(fn (object $r): array => ['id' => (int) $r->id, 'name' => (string) $r->name])
                ->all();
        });

        return collect($rows)->map(fn (array $r): object => (object) $r);
    }

    /**
     * @return Collection<int, object>
     */
    public static function specializations(): Collection
    {
        $rows = Cache::remember('taxonomy_specializations_v2', 3600, function (): array {
            return Specialization::query()
                ->select(['id', 'name'])
                ->orderBy('name')
                ->toBase()
                ->get()
                ->map(fn (object $s): array => ['id' => (int) $s->id, 'name' => (string) $s->name])
                ->all();
        });

        return collect($rows)->map(fn (array $s): object => (object) $s);
    }

    /**
     * @return Collection<int, object>
     */
    public static function blogCategories(): Collection
    {
        $rows = Cache::remember('taxonomy_blog_categories_v2', 300, function (): array {
            return BlogCategory::query()
                ->select(['id', 'name', 'slug'])
                ->withCount(['posts' => fn ($q) => $q->published()])
                ->orderBy('name')
                ->get()
                ->map(fn (BlogCategory $c): array => [
                    'id' => (int) $c->id,
                    'name' => (string) $c->name,
                    'slug' => (string) $c->slug,
                    'posts_count' => (int) $c->posts_count,
                ])
                ->all();
        });

        return collect($rows)->map(fn (array $c): object => (object) $c);
    }

    /**
     * @return Collection<int, object>
     */
    public static function blogTags(): Collection
    {
        $rows = Cache::remember('taxonomy_blog_tags_v2', 600, function (): array {
            return BlogTag::query()
                ->select(['id', 'name', 'slug'])
                ->orderBy('name')
                ->toBase()
                ->get()
                ->map(fn (object $t): array => [
                    'id' => (int) $t->id,
                    'name' => (string) $t->name,
                    'slug' => (string) $t->slug,
                ])
                ->all();
        });

        return collect($rows)->map(fn (array $t): object => (object) $t);
    }
}
