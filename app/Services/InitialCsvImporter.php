<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\MenuRecipe;
use App\Support\IngredientUnitConverter;

class InitialCsvImporter
{
    public function normalizeUnit(?string $rawUnit): ?string
    {
        return IngredientUnitConverter::normalize($rawUnit);
    }

    public function matchIngredient(string $rawName, iterable $ingredients, float $minSimilarity = 80.0): ?Ingredient
    {
        $needle = $this->normalizeText($rawName);
        if ($needle === '') {
            return null;
        }

        foreach ($ingredients as $ingredient) {
            if ($this->normalizeText($ingredient->name) === $needle) {
                return $ingredient;
            }
        }

        $bestMatch = null;
        $bestScore = 0.0;

        foreach ($ingredients as $ingredient) {
            $candidate = $this->normalizeText($ingredient->name);
            similar_text($needle, $candidate, $percent);

            $maxLen = max(strlen($needle), strlen($candidate));
            $levDistance = levenshtein($needle, $candidate);
            $levScore = $maxLen > 0 ? (1 - ($levDistance / $maxLen)) * 100 : 0.0;

            $score = max((float) $percent, $levScore);

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $ingredient;
            }
        }

        return $bestScore >= $minSimilarity ? $bestMatch : null;
    }

    public function importIngredients(string $filePath): array
    {
        $rows = $this->readCsvRows($filePath);
        $imported = 0;
        $skipped = [];
        $seenCodes = [];
        $seenNames = [];

        foreach ($rows as $index => $row) {
            $lineNumber = $index + 2;

            try {
                $code = trim((string) ($row['kode'] ?? $row['code'] ?? ''));
                $name = trim((string) ($row['nama_bahan'] ?? $row['name'] ?? $row['nama'] ?? ''));
                $rawUnit = $row['satuan'] ?? $row['unit'] ?? '';
                $normalizedUnit = $this->normalizeUnit((string) $rawUnit);

                if ($name === '') {
                    $skipped[] = "Baris {$lineNumber}: Nama bahan kosong.";

                    continue;
                }

                if ($normalizedUnit === null) {
                    $skipped[] = "Baris {$lineNumber} ({$name}): Satuan \"{$rawUnit}\" tidak dikenal.";

                    continue;
                }

                $lowerName = strtolower($name);
                if (
                    ($code !== '' && isset($seenCodes[strtolower($code)]))
                    || isset($seenNames[$lowerName])
                    || ($code !== '' && Ingredient::query()->where('kode', $code)->exists())
                    || Ingredient::query()->whereRaw('LOWER(TRIM(name)) = ?', [$lowerName])->exists()
                ) {
                    $skipped[] = "Baris {$lineNumber} ({$code} - {$name}): Data ganda, dilewati.";

                    continue;
                }

                if ($code === '') {
                    $code = $this->generateNextCode(Ingredient::class, 'kode', 'BHN-');
                }

                $stock = $this->parseNumber($row['stok_awal'] ?? $row['stock'] ?? $row['stok'] ?? 0);
                $minStock = $this->parseNumber($row['batas_minimum'] ?? $row['min_stock'] ?? $row['minimum_stock'] ?? 0);
                $lastPrice = $this->parseNumber($row['harga_per_satuan'] ?? $row['harga_bahan_terakhir'] ?? $row['harga'] ?? 0);

                $createData = [
                    'kode' => $code,
                    'name' => $name,
                    'unit' => $normalizedUnit,
                    'stock' => $stock,
                    'harga_bahan_terakhir' => $lastPrice,
                ];

                $model = new Ingredient;
                if ($model->isFillable('minimum_stock')) {
                    $createData['minimum_stock'] = $minStock;
                } elseif ($model->isFillable('min_stock')) {
                    $createData['min_stock'] = $minStock;
                }

                Ingredient::create($createData);

                $seenCodes[strtolower($code)] = true;
                $seenNames[$lowerName] = true;
                $imported++;
            } catch (\Throwable $e) {
                $skipped[] = "Baris {$lineNumber}: Tidak valid ({$e->getMessage()}).";
            }
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
        ];
    }

    public function importMenus(string $filePath): array
    {
        $rows = $this->readCsvRows($filePath);
        $imported = 0;
        $skipped = [];
        $seenCodes = [];
        $seenNames = [];

        foreach ($rows as $index => $row) {
            $lineNumber = $index + 2;

            try {
                $code = trim((string) ($row['kode'] ?? $row['code'] ?? ''));
                $name = trim((string) ($row['nama_menu'] ?? $row['name'] ?? $row['menu'] ?? ''));
                $category = trim((string) ($row['kategori'] ?? $row['category'] ?? 'Minuman'));
                $price = $this->parseNumber($row['harga_jual'] ?? $row['price'] ?? $row['harga'] ?? 0);

                if ($name === '' || $price <= 0) {
                    $skipped[] = "Baris {$lineNumber} ({$name}): Nama menu atau harga jual tidak valid.";

                    continue;
                }

                $lowerName = strtolower($name);
                if (
                    ($code !== '' && isset($seenCodes[strtolower($code)]))
                    || isset($seenNames[$lowerName])
                    || ($code !== '' && Menu::query()->where('kode', $code)->exists())
                    || Menu::query()->whereRaw('LOWER(TRIM(name)) = ?', [$lowerName])->exists()
                ) {
                    $skipped[] = "Baris {$lineNumber} ({$code} - {$name}): Menu ganda, dilewati.";

                    continue;
                }

                if ($code === '') {
                    $code = $this->generateNextCode(Menu::class, 'kode', 'MNU-');
                }

                $menu = Menu::create([
                    'kode' => $code,
                    'name' => $name,
                    'category' => $category,
                    'price' => $price,
                    'is_active' => true,
                ]);

                $menu->syncCostAndMargin();

                $seenCodes[strtolower($code)] = true;
                $seenNames[$lowerName] = true;
                $imported++;
            } catch (\Throwable $e) {
                $skipped[] = "Baris {$lineNumber}: Tidak valid ({$e->getMessage()}).";
            }
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
        ];
    }

    public function importRecipes(string $filePath): array
    {
        $rows = $this->readCsvRows($filePath);
        $ingredients = Ingredient::all();
        $imported = 0;
        $corrected = [];
        $skipped = [];
        $seenPairs = [];
        $affectedMenuIds = [];

        foreach ($rows as $index => $row) {
            $lineNumber = $index + 2;

            try {
                $menuCode = trim((string) ($row['kode_menu'] ?? $row['menu_code'] ?? ''));
                $menuName = trim((string) ($row['nama_menu'] ?? $row['menu_name'] ?? $row['menu'] ?? ''));
                $rawIngredientName = trim((string) ($row['nama_bahan'] ?? $row['ingredient_name'] ?? $row['bahan'] ?? ''));
                $quantity = $this->parseNumber($row['takaran'] ?? $row['quantity'] ?? $row['qty'] ?? 0);
                $rawUnit = $row['satuan'] ?? $row['unit'] ?? '';

                if (($menuCode === '' && $menuName === '') || $rawIngredientName === '' || $quantity <= 0) {
                    $skipped[] = "Baris {$lineNumber}: Data menu, bahan, atau takaran tidak valid.";

                    continue;
                }

                $normalizedRecipeUnit = $rawUnit !== ''
                    ? $this->normalizeUnit((string) $rawUnit)
                    : null;

                if ($rawUnit !== '' && $normalizedRecipeUnit === null) {
                    $skipped[] = "Baris {$lineNumber} ({$rawIngredientName}): Satuan \"{$rawUnit}\" tidak dikenal.";

                    continue;
                }

                $menu = null;
                if ($menuCode !== '') {
                    $menu = Menu::query()->where('kode', $menuCode)->first();
                }
                if (! $menu && $menuName !== '') {
                    $menu = Menu::query()->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($menuName)])->first();
                }

                if (! $menu) {
                    $skipped[] = "Baris {$lineNumber}: Menu \"{$menuCode} {$menuName}\" tidak ditemukan.";

                    continue;
                }

                $matchedIngredient = $this->matchIngredient($rawIngredientName, $ingredients);
                if (! $matchedIngredient) {
                    $skipped[] = "Baris {$lineNumber} ({$menu->kode}): Bahan \"{$rawIngredientName}\" tidak dikenal, tidak diimpor.";

                    continue;
                }

                $ingredientBaseUnit = IngredientUnitConverter::baseUnit($matchedIngredient->unit);
                $recipeUnit = $normalizedRecipeUnit ?? $ingredientBaseUnit;
                if (IngredientUnitConverter::baseUnit($recipeUnit) !== $ingredientBaseUnit) {
                    $skipped[] = "Baris {$lineNumber} ({$rawIngredientName}): Satuan resep tidak sesuai dengan satuan bahan.";

                    continue;
                }

                $pairKey = $menu->id.':'.$matchedIngredient->id;
                if (
                    isset($seenPairs[$pairKey])
                    || MenuRecipe::query()
                        ->where('menu_id', $menu->id)
                        ->where('ingredient_id', $matchedIngredient->id)
                        ->exists()
                ) {
                    $skipped[] = "Baris {$lineNumber} ({$menu->kode} - {$matchedIngredient->name}): Resep ganda, dilewati.";

                    continue;
                }

                if ($this->normalizeText($rawIngredientName) !== $this->normalizeText($matchedIngredient->name)) {
                    $corrected[] = "Baris {$lineNumber}: \"{$rawIngredientName}\" -> \"{$matchedIngredient->name}\"";
                }

                MenuRecipe::create([
                    'menu_id' => $menu->id,
                    'ingredient_id' => $matchedIngredient->id,
                    'quantity' => IngredientUnitConverter::toBase(
                        $quantity,
                        $recipeUnit,
                    ),
                ]);

                $seenPairs[$pairKey] = true;
                $affectedMenuIds[$menu->id] = true;
                $imported++;
            } catch (\Throwable $e) {
                $skipped[] = "Baris {$lineNumber}: Tidak valid ({$e->getMessage()}).";
            }
        }

        foreach (array_keys($affectedMenuIds) as $menuId) {
            $menu = Menu::find($menuId);
            if ($menu) {
                $menu->syncCostAndMargin();
            }
        }

        return [
            'imported' => $imported,
            'corrected' => $corrected,
            'skipped' => $skipped,
        ];
    }

    private function generateNextCode(string $modelClass, string $column, string $prefix): string
    {
        $count = $modelClass::query()->count() + 1;
        do {
            $code = $prefix.str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $exists = $modelClass::query()->where($column, $code)->exists();
            $count++;
        } while ($exists);

        return $code;
    }

    private function readCsvRows(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if (! $handle) {
            return [];
        }

        $headers = fgetcsv($handle, 0, ',');
        if (! $headers) {
            fclose($handle);

            return [];
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $normalizedHeaders = array_map(
            fn ($h): string => strtolower(trim(str_replace([' ', '-'], '_', (string) $h))),
            $headers
        );

        $rows = [];
        while (($data = fgetcsv($handle, 0, ',')) !== false) {
            if (count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $row = [];
            foreach ($normalizedHeaders as $idx => $key) {
                $row[$key] = $data[$idx] ?? null;
            }
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    private function normalizeText(string $value): string
    {
        $clean = strtolower(trim($value));
        $clean = preg_replace('/\s+/', ' ', $clean);

        return (string) $clean;
    }

    private function parseNumber(mixed $value): float
    {
        if (is_numeric($value)) {
            return round((float) $value, 2);
        }

        $cleaned = preg_replace('/[^0-9.-]/', '', (string) $value);
        if ($cleaned === '' || $cleaned === null) {
            return 0.0;
        }

        return round((float) $cleaned, 2);
    }
}
