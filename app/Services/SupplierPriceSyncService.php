<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\MenuRecipe;
use App\Support\IngredientUnitConverter;
use DateTimeImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class SupplierPriceSyncService
{
    /**
     * @return array{success: bool, message: string, updated: int, skipped: int, updated_at: ?string}
     */
    public function sync(): array
    {
        $url = trim((string) config('services.supplier.url'));
        $apiKey = trim((string) config('services.supplier.key'));

        if ($url === '' || $apiKey === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return $this->failed('Konfigurasi Supplier belum lengkap; harga terakhir tetap digunakan.');
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders(['X-API-Key' => $apiKey])
                ->connectTimeout(3)
                ->timeout((int) config('services.supplier.timeout', 10))
                ->get(rtrim($url, '/').'/harga-bahan');
        } catch (ConnectionException) {
            return $this->failed('Supplier tidak dapat dihubungi; harga terakhir tetap digunakan.');
        }

        if (! $response->successful()) {
            $message = $response->status() === 401
                ? 'Supplier menolak API key; harga terakhir tetap digunakan.'
                : "Supplier tidak tersedia (HTTP {$response->status()}); harga terakhir tetap digunakan.";

            return $this->failed($message);
        }

        $payload = $response->json();
        if (
            ! is_array($payload)
            || ! is_string($payload['diperbarui'] ?? null)
            || ! is_array($payload['data'] ?? null)
        ) {
            return $this->failed('Format respons Supplier tidak valid; harga terakhir tetap digunakan.');
        }

        $updatedAt = $this->validDate($payload['diperbarui']);
        if ($updatedAt === null) {
            return $this->failed('Tanggal pembaruan Supplier tidak valid; harga terakhir tetap digunakan.');
        }

        $codes = collect($payload['data'])
            ->filter(fn ($row): bool => is_array($row) && is_string($row['kode'] ?? null))
            ->map(fn (array $row): string => trim($row['kode']))
            ->filter()
            ->unique()
            ->all();
        $ingredients = Ingredient::query()
            ->whereIn('kode', $codes)
            ->get()
            ->keyBy('kode');
        $updatedIngredientIds = [];
        $seenCodes = [];
        $updated = 0;
        $skipped = 0;

        foreach ($payload['data'] as $row) {
            if (! is_array($row)) {
                $skipped++;

                continue;
            }

            $code = trim((string) ($row['kode'] ?? ''));
            $unit = IngredientUnitConverter::normalize((string) ($row['satuan_dasar'] ?? ''));
            $price = $row['harga_per_satuan'] ?? null;
            $ingredient = $ingredients->get($code);

            if (
                $code === ''
                || isset($seenCodes[$code])
                || ! $ingredient
                || ! in_array($unit, ['g', 'ml', 'pcs'], true)
                || ! is_numeric($price)
                || (float) $price <= 0
                || IngredientUnitConverter::normalize($ingredient->unit) === null
                || IngredientUnitConverter::baseUnit($ingredient->unit) !== $unit
            ) {
                $skipped++;

                continue;
            }

            $seenCodes[$code] = true;
            $ingredient->update([
                'harga_bahan_terakhir' => round(
                    (float) $price * IngredientUnitConverter::factor($ingredient->unit),
                    2,
                ),
                'harga_diperbarui_pada' => $updatedAt,
            ]);
            $updatedIngredientIds[] = $ingredient->id;
            $updated++;
        }

        if ($updatedIngredientIds !== []) {
            $menuIds = MenuRecipe::query()
                ->whereIn('ingredient_id', $updatedIngredientIds)
                ->distinct()
                ->pluck('menu_id');

            Menu::query()
                ->whereIn('id', $menuIds)
                ->get()
                ->each(fn (Menu $menu) => $menu->syncCostAndMargin());
        }

        return [
            'success' => $updated > 0,
            'message' => $updated > 0
                ? 'Harga bahan berhasil diperbarui dari Supplier.'
                : 'Tidak ada harga Supplier yang cocok; harga terakhir tetap digunakan.',
            'updated' => $updated,
            'skipped' => $skipped,
            'updated_at' => $updatedAt,
        ];
    }

    /**
     * @return array{success: false, message: string, updated: 0, skipped: 0, updated_at: null}
     */
    private function failed(string $message): array
    {
        return [
            'success' => false,
            'message' => $message,
            'updated' => 0,
            'skipped' => 0,
            'updated_at' => null,
        ];
    }

    private function validDate(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            return null;
        }

        return $date->format('Y-m-d');
    }
}
