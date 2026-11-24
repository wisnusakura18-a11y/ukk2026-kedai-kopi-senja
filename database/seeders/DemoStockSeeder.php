<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DemoStockSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $path = database_path('csv/seed_stok_demo.csv');
        if (! file_exists($path) || ! ($handle = fopen($path, 'r'))) {
            return;
        }

        $headers = fgetcsv($handle);
        if (! $headers) {
            fclose($handle);

            return;
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $headers);

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $data = array_combine($headers, array_pad($row, count($headers), null));
            $name = trim((string) ($data['nama_bahan'] ?? ''));
            $amount = (float) ($data['jumlah'] ?? 0);

            if ($name === '') {
                continue;
            }

            $ingredient = Ingredient::query()
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($name)])
                ->first();

            if ($ingredient) {
                // Set stok sesuai keadaan awal pengujian (contoh: Susu UHT = 0.3 liter)
                $ingredient->update(['stock' => round($amount, 2)]);
            }
        }

        fclose($handle);
    }
}
