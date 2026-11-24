<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterCategorySeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('csv/master_kategori_menu.csv');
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
            $name = trim((string) ($data['nama_kategori'] ?? ''));
            $code = trim((string) ($data['kode_kategori'] ?? ''));

            if ($name === '') {
                continue;
            }

            // Jika tabel menu_categories tersedia, simpan master kategori
            if (DB::getSchemaBuilder()->hasTable('menu_categories')) {
                DB::table('menu_categories')->updateOrInsert(
                    ['name' => $name],
                    ['code' => $code !== '' ? $code : null, 'updated_at' => now(), 'created_at' => now()]
                );
            }
        }

        fclose($handle);
    }
}
