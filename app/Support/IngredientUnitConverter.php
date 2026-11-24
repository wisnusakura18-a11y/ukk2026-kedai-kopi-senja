<?php

namespace App\Support;

use InvalidArgumentException;

final class IngredientUnitConverter
{
    private const UNITS = [
        'kg' => ['base' => 'g', 'factor' => 1000],
        'kilo' => ['base' => 'g', 'factor' => 1000],
        'kilogram' => ['base' => 'g', 'factor' => 1000],
        'g' => ['base' => 'g', 'factor' => 1],
        'gr' => ['base' => 'g', 'factor' => 1],
        'gram' => ['base' => 'g', 'factor' => 1],
        'grams' => ['base' => 'g', 'factor' => 1],
        'liter' => ['base' => 'ml', 'factor' => 1000],
        'litre' => ['base' => 'ml', 'factor' => 1000],
        'ltr' => ['base' => 'ml', 'factor' => 1000],
        'l' => ['base' => 'ml', 'factor' => 1000],
        'ml' => ['base' => 'ml', 'factor' => 1],
        'mililiter' => ['base' => 'ml', 'factor' => 1],
        'milliliter' => ['base' => 'ml', 'factor' => 1],
        'cc' => ['base' => 'ml', 'factor' => 1],
        'pcs' => ['base' => 'pcs', 'factor' => 1],
        'pc' => ['base' => 'pcs', 'factor' => 1],
        'piece' => ['base' => 'pcs', 'factor' => 1],
        'pieces' => ['base' => 'pcs', 'factor' => 1],
        'buah' => ['base' => 'pcs', 'factor' => 1],
        'biji' => ['base' => 'pcs', 'factor' => 1],
        'butir' => ['base' => 'pcs', 'factor' => 1],
        'bungkus' => ['base' => 'pcs', 'factor' => 1],
        'sachet' => ['base' => 'pcs', 'factor' => 1],
        'cup' => ['base' => 'pcs', 'factor' => 1],
        'botol' => ['base' => 'pcs', 'factor' => 1],
        'kaleng' => ['base' => 'pcs', 'factor' => 1],
        'unit' => ['base' => 'pcs', 'factor' => 1],
    ];

    public static function normalize(?string $unit): ?string
    {
        $key = strtolower(trim((string) $unit));
        $key = (string) preg_replace('/[^a-z]/', '', $key);

        return match (self::UNITS[$key]['base'] ?? null) {
            'g' => $key === 'kg' || $key === 'kilo' || $key === 'kilogram' ? 'kg' : 'g',
            'ml' => in_array($key, ['liter', 'litre', 'ltr', 'l'], true) ? 'liter' : 'ml',
            'pcs' => 'pcs',
            default => null,
        };
    }

    public static function baseUnit(string $unit): string
    {
        return self::details($unit)['base'];
    }

    public static function factor(string $unit): float
    {
        return (float) self::details($unit)['factor'];
    }

    public static function toBase(float $quantity, string $unit): float
    {
        return $quantity * self::factor($unit);
    }

    public static function fromBase(float $quantity, string $unit): float
    {
        return round($quantity / self::factor($unit), 6);
    }

    private static function details(string $unit): array
    {
        $normalized = self::normalize($unit);

        if ($normalized === null) {
            throw new InvalidArgumentException("Satuan bahan \"{$unit}\" tidak didukung.");
        }

        return self::UNITS[$normalized];
    }
}
