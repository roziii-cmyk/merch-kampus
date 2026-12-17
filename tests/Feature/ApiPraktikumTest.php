<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApiPraktikumTest extends TestCase
{
    use RefreshDatabase;

    public function test_pesan_page_displays_provinces_and_returns_cities(): void
    {
        Http::fake([
            'emsifa.github.io/api-wilayah-indonesia/api/provinces.json' => Http::response([
                ['id' => '11', 'name' => 'ACEH'],
                ['id' => '31', 'name' => 'DKI JAKARTA'],
            ], 200),
            'emsifa.github.io/api-wilayah-indonesia/api/regencies/11.json' => Http::response([
                ['id' => '1101', 'name' => 'KABUPATEN SIMEULUE'],
            ], 200),
        ]);

        $this->get('/pesan')
            ->assertOk()
            ->assertSee('Form Pesanan Souvenir')
            ->assertSee('DKI JAKARTA');

        $this->getJson('/pesan/kota/11')
            ->assertOk()
            ->assertExactJson([
                ['id' => '1101', 'name' => 'KABUPATEN SIMEULUE'],
            ]);
    }

    public function test_external_api_failures_do_not_crash_app(): void
    {
        Http::fake([
            'emsifa.github.io/*' => fn () => throw new ConnectionException('Offline'),
            'api.open-meteo.com/*' => fn () => throw new ConnectionException('Offline'),
        ]);

        $this->get('/pesan')
            ->assertOk()
            ->assertSee('Form Pesanan Souvenir');

        $this->getJson('/pesan/kota/11')
            ->assertOk()
            ->assertExactJson([]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Cuaca Jakarta saat ini:');
    }

    public function test_landing_page_shows_weather_banner_when_api_succeeds(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => ['temperature_2m' => 30.5, 'wind_speed_10m' => 8.2],
            ], 200),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Cuaca Jakarta saat ini:')
            ->assertSee('30.5');
    }

    public function test_rest_api_products_crud_and_search(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1. GET /api/products (200)
        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'slug', 'category', 'price', 'stock', 'description', 'is_featured'],
                ],
            ]);

        // 2. GET /api/products/1 (200)
        $first = Product::firstOrFail();
        $this->getJson("/api/products/{$first->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $first->id)
            ->assertJsonPath('data.name', $first->name);

        // 3. GET /api/products/9999 (404)
        $this->getJson('/api/products/9999')->assertNotFound();

        // 4. POST /api/products dengan Body A (201)
        $createResponse = $this->postJson('/api/products', [
            'name' => 'Tumbler Paramadina',
            'price' => 95000,
            'stock' => 25,
            'description' => 'Tumbler 500 ml',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Tumbler Paramadina')
            ->assertJsonPath('data.slug', 'tumbler-paramadina')
            ->assertJsonPath('data.price', 95000)
            ->assertJsonPath('data.stock', 25);

        $newId = $createResponse->json('data.id');
        $this->assertNotNull($newId);

        // 5. POST /api/products dengan Body B (422)
        $this->postJson('/api/products', [
            'name' => '',
            'price' => 'abc',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'price', 'stock']);

        // 6. PUT /api/products/{id} dengan Body C (200)
        $this->putJson("/api/products/{$first->id}", [
            'price' => 90000,
        ])->assertOk()
            ->assertJsonPath('data.price', 90000);

        $this->assertSame(90000, $first->fresh()->price);

        // 7. GET /api/products?search=kaos (200) & tidak ada hasil (200, [])
        $this->getJson('/api/products?search=kaos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Kaos Kampus Navy');

        $this->getJson('/api/products?search=tidakadaprodukini')
            ->assertOk()
            ->assertExactJson(['data' => []]);

        // 8. DELETE /api/products/{id baru} (204)
        $this->deleteJson("/api/products/{$newId}")->assertNoContent();
        $this->assertDatabaseMissing('products', ['id' => $newId]);
    }
}
