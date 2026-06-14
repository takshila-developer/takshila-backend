<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class EngageableType
{
    public const PRODUCT = 'product';

    public const POST = 'post';

    /** @var array<string, class-string<Model>> */
    public const MAP = [
        self::PRODUCT => Product::class,
        self::POST => Post::class,
    ];

    /**
     * @return class-string<Model>
     */
    public static function modelClass(string $type): string
    {
        $type = strtolower(trim($type));

        if (! isset(self::MAP[$type])) {
            throw new InvalidArgumentException("Unsupported engageable type: {$type}");
        }

        return self::MAP[$type];
    }

    public static function isValid(string $type): bool
    {
        return isset(self::MAP[strtolower(trim($type))]);
    }

    public static function resolve(string $type, int $id): Model
    {
        $class = self::modelClass($type);

        return $class::query()->findOrFail($id);
    }

    public static function labelFor(Model $model): string
    {
        return match ($model::class) {
            Product::class => self::PRODUCT,
            Post::class => self::POST,
            default => class_basename($model),
        };
    }
}
