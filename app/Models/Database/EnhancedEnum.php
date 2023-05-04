<?php

declare(strict_types=1);

namespace App\Models\Database;

trait EnhancedEnum
{

    public static function tryFromName(?string $name): ?static
    {
        $reflection = new \ReflectionEnum(static::class);

        if (!$name) return null;

        return $reflection->hasCase($name)
            ? $reflection->getCase($name)->getValue()
            : null;
    }

    public static function toArray(): array
    {
        $array = [];

        foreach (self::cases() as $case) {
            $array[$case->name] = $case->value;
        }

        return $array;
    }

}
