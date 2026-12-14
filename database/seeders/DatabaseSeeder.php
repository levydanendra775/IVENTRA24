<?php

namespace Database\Seeders;

use App\Models\InventorySetting;
use App\Models\Material;
use App\Models\MaterialUsage;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\SupplierCatalogItem;
use App\Models\User;
use App\Services\InventoryCalculationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/excel_data.json');
        $data = json_decode(file_get_contents($jsonPath), true);

        // 1. Seed Users (4 roles sesuai Project Charter)
        $users = [
            [
                'name' => 'Owner A24 Warkop',
                'email' => 'owner@a24warkop.id',
                'role' => 'owner',
                'phone' => '081200000001',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Admin Gudang (Budi Jaya)',
                'email' => 'admin@a24warkop.id',
                'role' => 'admin',
                'phone' => '081200000002',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Staff Purchasing',
                'email' => 'purchasing@a24warkop.id',
                'role' => 'purchasing',
                'phone' => '081200000003',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Barista Operasional',
                'email' => 'barista@a24warkop.id',
                'role' => 'barista',
                'phone' => '081200000004',
                'password' => Hash::make('password123'),
            ],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(['email' => $u['email']], $u);
        }

        // 2. Seed Inventory Settings (Petunjuk)
        $settings = [
            ['key' => 'service_level', 'label' => 'Tingkat Layanan (Service Level)', 'value' => 0.95, 'description' => 'Asumsi: 95% (0.95). Nilai Z dihitung otomatis via NORMSINV.'],
            ['key' => 'shelf_life_short_max', 'label' => 'Batas Shelf Life Singkat (hari)', 'value' => 30, 'description' => 'Shelf life < batas ini dikelompokkan sebagai Singkat.'],
            ['key' => 'shelf_life_long_min', 'label' => 'Batas Shelf Life Lama (hari)', 'value' => 90, 'description' => 'Shelf life > batas ini = Lama; di antaranya = Sedang.'],
            ['key' => 'stockout_threshold', 'label' => 'Ambang Sering Habis (stockout/bulan)', 'value' => 2, 'description' => 'Stockout >= nilai ini per bulan dianggap sering habis.'],
            ['key' => 'safety_factor_high', 'label' => 'Faktor Safety Stock - Tinggi', 'value' => 1.5, 'description' => 'Digunakan untuk bahan umur simpan Lama + sering habis.'],
            ['key' => 'safety_factor_medium', 'label' => 'Faktor Safety Stock - Sedang', 'value' => 1.0, 'description' => 'Digunakan untuk bahan Lama + jarang habis, atau umur simpan Sedang.'],
            ['key' => 'safety_factor_low', 'label' => 'Faktor Safety Stock - Rendah', 'value' => 0.5, 'description' => 'Digunakan untuk bahan kedaluwarsa Singkat agar tidak terbuang.'],
            ['key' => 'low_stock_multiplier', 'label' => 'Batas Status Menipis (x ROP)', 'value' => 1.2, 'description' => 'Stok <= 1.2 x ROP (di atas ROP) berstatus Menipis.'],
            ['key' => 'expiry_warn_1_days', 'label' => 'Peringatan Kedaluwarsa 1 (hari)', 'value' => 7, 'description' => 'Notifikasi peringatan H-7 sebelum tanggal kedaluwarsa.'],
            ['key' => 'expiry_warn_2_days', 'label' => 'Peringatan Kedaluwarsa 2 (hari)', 'value' => 3, 'description' => 'Notifikasi peringatan mendesak H-3 sebelum tanggal kedaluwarsa.'],
        ];

        foreach ($settings as $s) {
            InventorySetting::updateOrCreate(['key' => $s['key']], $s);
        }

        // 3. Seed Suppliers + Map Peta_Supplier
        $mapByDbName = [];
        foreach ($data['supplier_map'] as $m) {
            if (!empty($m['database_name'])) {
                $mapByDbName[strtolower($m['database_name'])][] = $m;
            }
        }

        $supplierByDbName = [];
        foreach ($data['suppliers'] as $s) {
            $name = $s['name'];
            $aliases = [];
            $needsConfirm = false;
            foreach ($mapByDbName[strtolower($name)] ?? [] as $m) {
                $aliases[] = $m['catalog_name'];
                if (stripos($m['notes'], 'konfirmasi') !== false) {
                    $needsConfirm = true;
                }
            }

            $supplier = Supplier::create([
                'excel_no' => is_numeric($s['excel_no']) ? (int) $s['excel_no'] : null,
                'name' => $name,
                'catalog_alias' => $aliases ? implode(', ', $aliases) : null,
                'phone' => $s['phone'] ?: null,
                'supplied_items' => $s['supplied_items'] ?: null,
                'branches' => $s['branches'] ?: null,
                'address' => $s['address'] ?: null,
                'notes' => $s['notes'] ?: null,
                'needs_confirmation' => $needsConfirm || stripos($s['notes'], 'konfirmasi') !== false,
            ]);

            $supplierByDbName[strtolower($name)] = $supplier;
        }

        // Add unmapped catalog suppliers ("Online", "Supp W.Uwuh") so FK links cleanly
        $catalogToSupplier = [];
        foreach ($data['supplier_map'] as $m) {
            $catName = $m['catalog_name'];
            $dbName = $m['database_name'];
            if ($dbName !== '' && isset($supplierByDbName[strtolower($dbName)])) {
                $catalogToSupplier[$catName] = $supplierByDbName[strtolower($dbName)]->id;
            } else {
                $extra = Supplier::firstOrCreate(
                    ['name' => $catName],
                    [
                        'catalog_alias' => $catName,
                        'notes' => $m['notes'] ?: 'Supplier dari katalog purchasing (belum ada di Database_Supplier)',
                        'needs_confirmation' => true,
                    ]
                );
                $catalogToSupplier[$catName] = $extra->id;
            }
        }

        // 4. Seed Materials (79 Master_Bahan Bar)
        $materialByCode = [];
        foreach ($data['materials'] as $mat) {
            $storage = $mat['storage_location_raw'];
            if ($storage === '' || is_numeric($storage)) {
                $lowerName = strtolower($mat['name']);
                $isChilled = str_contains($lowerName, 'keju')
                    || str_contains($lowerName, 'butter')
                    || str_contains($lowerName, 'susu')
                    || str_contains($lowerName, 'ice cream')
                    || str_contains($lowerName, 'strawberry')
                    || str_contains($lowerName, 'mint')
                    || str_contains($lowerName, 'lemon')
                    || str_contains($lowerName, 'mayonnaise');
                $storage = $isChilled ? 'Kulkas / Chiller' : 'Rak bahan kering';
            }

            $fefo = in_array($mat['fefo_required'], ['Ya', 'Opsional', 'Tidak'], true)
                ? $mat['fefo_required']
                : 'Ya';

            $created = Material::create([
                'code' => $mat['code'],
                'name' => $mat['name'],
                'category' => $mat['category'] ?: 'Bar',
                'unit' => $mat['unit'] ?: 'Pcs',
                'catalog_qty' => $mat['catalog_qty'] ?: 1,
                'supplier_id' => $catalogToSupplier[$mat['supplier_catalog_name']] ?? null,
                'supplier_catalog_name' => $mat['supplier_catalog_name'] ?: null,
                'purchase_frequency' => $mat['purchase_frequency'] ?: null,
                'reference_price' => $mat['reference_price'] ?: 0,
                'lead_time_days' => $mat['lead_time_days'] ?: 0,
                'shelf_life_days' => $mat['shelf_life_days'],
                'fefo_required' => $fefo,
                'storage_location' => $storage,
                'stockout_per_month' => $mat['stockout_per_month'] ?: 0,
            ]);

            $materialByCode[$created->code] = $created;
        }

        // 5. Seed Stock Batches (62 Stok_Batch)
        $adminUser = User::where('role', 'admin')->first();
        foreach ($data['batches'] as $batch) {
            $material = $materialByCode[$batch['material_code']] ?? null;
            if (!$material) {
                continue;
            }

            StockBatch::create([
                'material_id' => $material->id,
                'supplier_id' => $material->supplier_id,
                'batch_number' => $batch['batch_number'] ?: ('B-' . $material->code),
                'entry_date' => $batch['entry_date'] ?: '2026-10-18',
                'expiry_date' => $batch['expiry_date'],
                'initial_qty' => $batch['initial_qty'],
                'remaining_qty' => $batch['remaining_qty'],
                'unit_price' => $material->reference_price,
                'notes' => $batch['notes'] ?: null,
                'created_by' => $adminUser?->id,
            ]);
        }

        // 6. Seed Pemakaian_Harian (BAR-002 Kopi Dampit sample)
        $baristaUser = User::where('role', 'barista')->first();
        foreach ($data['daily_usages'] as $usage) {
            $material = $materialByCode[$usage['material_code']] ?? null;
            if (!$material) {
                continue;
            }

            MaterialUsage::create([
                'material_id' => $material->id,
                'usage_date' => $usage['usage_date'],
                'quantity' => $usage['quantity'],
                'notes' => 'Data historis pemakaian harian (dari Excel)',
                'recorded_by' => $baristaUser?->id,
            ]);
        }

        // 7. Seed Supplier Catalog Items (232 Katalog_Barang_Supplier)
        foreach ($data['catalog_items'] as $ci) {
            SupplierCatalogItem::create([
                'code' => $ci['code'],
                'name' => $ci['name'],
                'supplier_source' => $ci['supplier_source'] ?: null,
                'supplier_name' => $ci['supplier_name'] ?: null,
                'unit' => $ci['unit'] ?: null,
                'reference_price' => $ci['reference_price'] ?: 0,
                'category' => $ci['category'] ?: null,
                'frequency' => $ci['frequency'] ?: null,
                'catalog_qty' => $ci['catalog_qty'] ?: 1,
                'price_updated_at' => $ci['price_updated_at'] ?: null,
                'notes' => $ci['notes'] ?: null,
            ]);
        }

        // 8. Sync initial notifications
        app(InventoryCalculationService::class)->syncNotifications();
    }
}
