<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

class ProductSearchService
{
    public const MIN_QUERY_LENGTH = 2;

    private const STOP_WORDS = ['a', 'an', 'and', 'the', 'of', 'in', 'with', 'to', 'for'];

    public function applyQuery(Builder $query, string $term): void
    {
        $term = trim($term);
        if (mb_strlen($term) < self::MIN_QUERY_LENGTH) {
            $query->whereRaw('1 = 0');

            return;
        }

        // Every word must match some field, so "emerald ring" finds all emerald rings, not just that exact phrase.
        $tokens = $this->tokens($term);

        $query->where(function (Builder $all) use ($tokens) {
            foreach ($tokens as $token) {
                $like = '%'.$this->escapeLike($token).'%';
                $all->where(fn (Builder $q) => $this->matchAnyField($q, $like));
            }
        });
    }

    /**
     * Words of at least two characters with a plural "s" trimmed ("rings" also matches "ring").
     *
     * @return list<string>
     */
    public function tokens(string $term): array
    {
        $words = preg_split('/\s+/u', mb_strtolower(trim($term)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = [];
        foreach ($words as $word) {
            if (in_array($word, self::STOP_WORDS, true)) {
                continue;
            }
            if (mb_strlen($word) > 3 && str_ends_with($word, 's') && ! str_ends_with($word, 'ss')) {
                $word = mb_substr($word, 0, -1);
            }
            if (mb_strlen($word) >= self::MIN_QUERY_LENGTH) {
                $tokens[$word] = true;
            }
        }

        return $tokens === [] ? [mb_strtolower(trim($term))] : array_keys($tokens);
    }

    private function matchAnyField(Builder $q, string $like): void
    {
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
