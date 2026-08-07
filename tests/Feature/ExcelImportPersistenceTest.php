<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Category;
use App\Models\OrderItemDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExcelImportPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Super Admin', 'Manager', 'Admin', 'Design', 'Produksi', 'Customer'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }

        $this->customer = User::factory()->create([
            'role_id' => Role::where('name', 'Customer')->first()->id,
        ]);

        // Butuh minimal satu admin agar sendSystemMessage() punya sender untuk chat pesanan
        User::factory()->create([
            'role_id' => Role::where('name', 'Super Admin')->first()->id,
        ]);

        // Simulasikan schema Jersey yang dipakai untuk import Excel (id & nama seperti di DB)
        $this->category = Category::create([
            'name'       => 'Jersey',
            'base_price' => 125000,
            'attributes_schema' => [
                [
                    'id' => 'jenis_kerah', 'name' => 'Jenis Kerah', 'type' => 'select', 'required' => true,
                    'options' => [
                        ['value' => 'O-Neck V2', 'price_modifier' => 0],
                        ['value' => 'Classic V9', 'price_modifier' => 20000],
                    ],
                ],
                [
                    'id' => 'jenis_bahan', 'name' => 'Jenis Bahan', 'type' => 'select', 'required' => true,
                    'options' => [
                        ['value' => 'Milano Grade B', 'price_modifier' => 0],
                        ['value' => 'Milano Premium', 'price_modifier' => 10000],
                    ],
                ],
                [
                    'id' => 'size', 'name' => 'Ukuran', 'type' => 'select', 'required' => true,
                    'options' => [
                        ['value' => 'L', 'price_modifier' => 0],
                        ['value' => 'XL', 'price_modifier' => 0],
                    ],
                ],
            ],
        ]);
    }

    public function test_imported_excel_items_are_persisted_to_order_item_details()
    {
        // Payload identik dengan hasil importExcel → submitOrder
        $response = $this->actingAs($this->customer)->postJson(route('pesan.store'), [
            'phone'         => '081234567890',
            'category_id'   => $this->category->id,
            'team_name'     => 'Tim Excel',
            'total_qty'     => 2,
            'prioritas'     => 'normal',
            'items'         => [
                [
                    'no'   => '10',
                    'nama' => 'ANDI',
                    'size' => 'L',
                    'customizations' => [
                        'jenis_kerah' => 'O-Neck V2',
                        'jenis_bahan' => 'Milano Grade B',
                        'size'        => 'L',
                    ],
                ],
                [
                    'no'   => '7',
                    'nama' => 'BUDI',
                    'size' => 'XL',
                    'customizations' => [
                        'jenis_kerah' => 'Classic V9',
                        'jenis_bahan' => 'Milano Premium',
                        'size'        => 'XL',
                    ],
                ],
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('order_item_details', ['no_punggung' => '10', 'size' => 'L']);
        $this->assertDatabaseHas('order_item_details', ['no_punggung' => '7', 'size' => 'XL']);

        $andi = OrderItemDetail::where('no_punggung', '10')->first();
        $this->assertEquals([
            'jenis_kerah' => 'O-Neck V2',
            'jenis_bahan' => 'Milano Grade B',
            'size'        => 'L',
        ], $andi->customizations);

        $budi = OrderItemDetail::where('no_punggung', '7')->first();
        $this->assertEquals('Classic V9', $budi->customizations['jenis_kerah']);
        $this->assertEquals('Milano Premium', $budi->customizations['jenis_bahan']);
        $this->assertEquals('XL', $budi->customizations['size']);
    }
}
