<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

class ProductSearchService
{
    public const MIN_QUERY_LENGTH = 2;

    public function applyQuery(Builder $query, string $term): void
    {
        $term = trim($term);
        if (mb_strlen($term) < self::MIN_QUERY_LENGTH) {
            $query->whereRaw('1 = 0');

            return;
        }

        $like = '%'.$this->escapeLike($term).'%';

        $query->where(function (Builder $q) use ($like) {
            $q->where('products.name', 'like', $like)
                ->orWhere('products.slug', 'like', $like)
                ->orWhere('products.details', 'like', $like)
                ->orWhereHas('tags', fn (Builder $t) => $t->where('name', 'like', $like))
                ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', $like))
                ->orWhereHas('user', function (Builder $u) use ($like) {
                    $u->where('active', true)
                        ->where(function (Builder $inner) use ($like) {
                            $inner->where('username', 'like', $like)
                                ->orWhere('name', 'like', $like);
                        });
                });
        });
    }

    public function applyRelevanceOrder(Builder $query, string $term): void
    {
        $escaped = $this->escapeLike(trim($term));
        $prefix = $escaped.'%';
        $wordStart = '% '.$escaped.'%';
        $lowerTerm = mb_strtolower(trim($term));

        $query->orderByRaw(
            "CASE
                WHEN LOWER(products.name) = ? THEN 0
                WHEN products.name LIKE ? THEN 1
                WHEN products.name LIKE ? THEN 2
                WHEN EXISTS (
                    SELECT 1 FROM users
                    WHERE users.id = products.user_id
                      AND users.active = 1
                      AND (LOWER(users.username) = ? OR LOWER(users.name) = ?)
                ) THEN 3
                WHEN EXISTS (
                    SELECT 1 FROM users
                    WHERE users.id = products.user_id
                      AND users.active = 1
                      AND (users.username LIKE ? OR users.name LIKE ?)
                ) THEN 4
                ELSE 9
            END",
            [$lowerTerm, $prefix, $wordStart, $lowerTerm, $lowerTerm, $prefix, $prefix]
        )->orderByDesc('products.created_at');
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
