<?php

namespace Tests\Feature;

use App\Models\InventoryNotification;
use App\Models\Material;
use App\Models\StockBatch;
use App\Models\User;
use App\Services\InventoryCalculationService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventraSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_excel_seed_and_bar002_rop_safety_stock_calculation_matches_excel(): void
    {
        $this->assertDatabaseCount('materials', 79);
        $this->assertDatabaseCount('suppliers', 49);
        $this->assertDatabaseCount('stock_batches', 62);
        $this->assertDatabaseCount('material_usages', 14);
        $this->assertDatabaseCount('supplier_catalog_items', 232);

        $calc = app(InventoryCalculationService::class);
        $bar002 = Material::where('code', 'BAR-002')->firstOrFail();
        $analysis = $calc->analyzeMaterial($bar002);

        $this->assertEquals('Lama', $analysis['expiry_group']);
        $this->assertEquals('Sedang', $analysis['safety_priority']);
        $this->assertEquals(3.71, $analysis['avg_daily_usage']);
        $this->assertEquals(0.8, $analysis['std_dev']);
        $this->assertEquals(1.9, $analysis['safety_stock']);
        $this->assertEquals(9.3, $analysis['rop']);
        $this->assertEquals(20.0, $analysis['current_stock']);
        $this->assertEquals('AMAN', $analysis['stock_status']);
    }

    public function test_fefo_deducts_earliest_expiring_batch_first_and_triggers_notifications(): void
    {
        $calc = app(InventoryCalculationService::class);
        $barista = User::where('role', 'barista')->firstOrFail();
        $bar002 = Material::where('code', 'BAR-002')->firstOrFail();

        // Tambah batch baru dengan tanggal kedaluwarsa LEBIH DEKAT (H-2 dari hari ini)
        $urgentBatch = StockBatch::create([
            'material_id' => $bar002->id,
            'supplier_id' => $bar002->supplier_id,
            'batch_number' => 'B-TEST-FEFO-URGENT',
            'entry_date' => Carbon::today()->subDays(1)->format('Y-m-d'),
            'expiry_date' => Carbon::today()->addDays(2)->format('Y-m-d'),
            'initial_qty' => 5,
            'remaining_qty' => 5,
            'unit_price' => $bar002->reference_price,
            'created_by' => $barista->id,
        ]);

        // Pakai 7 pcs: harus mengambil 5 pcs dari $urgentBatch dulu, lalu 2 pcs dari batch 2027
        $usage = $calc->recordUsageWithFefo(
            $bar002,
            7,
            Carbon::today()->format('Y-m-d'),
            'Uji FEFO',
            $barista->id
        );

        $urgentBatch->refresh();
        $this->assertEquals(0.0, $urgentBatch->remaining_qty);
        $this->assertCount(2, $usage->allocations);
        $this->assertEquals($urgentBatch->id, $usage->allocations->first()->stock_batch_id);
        $this->assertEquals(5.0, $usage->allocations->first()->quantity_taken);

        // Pakai lagi 17 pcs (sisa total menjadi 1 pcs <= safety_stock 1.8 => KRITIS)
        $calc->recordUsageWithFefo(
            $bar002,
            17,
            Carbon::today()->format('Y-m-d'),
            'Uji Kritis',
            $barista->id
        );

        $this->assertTrue(
            InventoryNotification::where('material_id', $bar002->id)
                ->where('alert_type', 'KRITIS')
                ->where('is_resolved', false)
                ->exists()
        );
    }

    public function test_role_based_access_control_and_pages(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $purchasing = User::where('role', 'purchasing')->firstOrFail();
        $barista = User::where('role', 'barista')->firstOrFail();

        // Barista: boleh dashboard, bahan, pemakaian, notifikasi; dilarang barang masuk, pengguna, pengaturan, stok opname, pembelian, laporan
        $this->actingAs($barista)->get('/dashboard')->assertOk();
        $this->actingAs($barista)->get('/bahan')->assertOk();
        $this->actingAs($barista)->get('/pemakaian')->assertOk();
        $this->actingAs($barista)->get('/notifikasi')->assertOk();
        $this->actingAs($barista)->get('/barang-masuk')->assertForbidden();
        $this->actingAs($barista)->get('/supplier')->assertForbidden();
        $this->actingAs($barista)->get('/laporan')->assertForbidden();
        $this->actingAs($barista)->get('/pengguna')->assertForbidden();
        $this->actingAs($barista)->get('/pengaturan')->assertForbidden();
        $this->actingAs($barista)->get('/stok-opname')->assertForbidden();
        $this->actingAs($barista)->get('/pembelian')->assertForbidden();

        // Purchasing: boleh pembelian, supplier, katalog, barang masuk (lihat ketersediaan), laporan; dilarang pemakaian, pengguna, pengaturan, stok opname
        $this->actingAs($purchasing)->get('/pembelian')->assertOk();
        $this->actingAs($purchasing)->get('/supplier')->assertOk();
        $this->actingAs($purchasing)->get('/katalog-supplier')->assertOk();
        $this->actingAs($purchasing)->get('/barang-masuk')->assertOk();
        $this->actingAs($purchasing)->get('/laporan')->assertOk();
        $this->actingAs($purchasing)->get('/pemakaian')->assertForbidden();
        $this->actingAs($purchasing)->get('/stok-opname')->assertForbidden();
        $this->actingAs($purchasing)->get('/pengguna')->assertForbidden();
        $this->actingAs($purchasing)->get('/pengaturan')->assertForbidden();

        // Admin: boleh barang masuk, stok opname, pengaturan; dilarang manajemen pengguna
        $this->actingAs($admin)->get('/barang-masuk')->assertOk();
        $this->actingAs($admin)->get('/stok-opname')->assertOk();
        $this->actingAs($admin)->get('/pengaturan')->assertOk();
        $this->actingAs($admin)->get('/pengguna')->assertForbidden();

        // Owner: boleh semuanya termasuk manajemen pengguna
        $bar002 = Material::where('code', 'BAR-002')->firstOrFail();
        $this->actingAs($owner)->get('/')->assertRedirect('/dashboard');
        $this->actingAs($owner)->get('/login')->assertRedirect('/dashboard');
        $this->actingAs($owner)->get('/home')->assertRedirect('/dashboard');
        $this->actingAs($owner)->get('/pengguna')->assertOk();
        $this->actingAs($owner)->get('/laporan')->assertOk();
        $this->actingAs($owner)->get('/bahan/' . $bar002->id)->assertOk();
    }
}
