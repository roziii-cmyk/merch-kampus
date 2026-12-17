<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AdminProductCrudTest extends TestCase
{
    use RefreshDatabase;

    private function seedAccountsAndProducts(): array
    {
        $this->seed(DatabaseSeeder::class);

        return [
            'admin' => User::where('email', 'admin@merch.test')->firstOrFail(),
            'staf' => User::where('email', 'staf@merch.test')->firstOrFail(),
        ];
    }

    public function test_guest_is_redirected_to_login_for_admin_product_routes(): void
    {
        $this->seedAccountsAndProducts();
        $product = Product::firstOrFail();

        $this->get('/admin/products')->assertRedirect('/login');
        $this->get('/admin/products/create')->assertRedirect('/login');
        $this->post('/admin/products', [])->assertRedirect('/login');
        $this->get("/admin/products/{$product->id}/edit")->assertRedirect('/login');
        $this->put("/admin/products/{$product->id}", [])->assertRedirect('/login');
        $this->delete("/admin/products/{$product->id}")->assertRedirect('/login');
    }

    public function test_admin_and_staf_can_create_and_update_product(): void
    {
        ['admin' => $admin, 'staf' => $staf] = $this->seedAccountsAndProducts();

        $this->actingAs($staf)
            ->get('/admin/products/create')
            ->assertOk()
            ->assertSee('Tambah produk');

        $this->actingAs($staf)
            ->post('/admin/products', [
                'name' => 'Pin Enamel Kampus',
                'category' => 'Aksesoris',
                'price' => 15000,
                'stock' => 30,
                'description' => 'Pin logam enamel warna kampus.',
                'is_featured' => '1',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success', 'Produk berhasil ditambahkan.');

        $product = Product::where('name', 'Pin Enamel Kampus')->firstOrFail();
        $this->assertSame('pin-enamel-kampus', $product->slug);
        $this->assertTrue((bool) $product->is_featured);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Ubah produk')
            ->assertSee('Pin Enamel Kampus');

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => 'Pin Enamel Kampus',
                'category' => 'Aksesoris',
                'price' => 18000,
                'stock' => 25,
                'description' => 'Edisi diperbarui.',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success', 'Produk berhasil diperbarui.');

        $product->refresh();
        $this->assertSame(18000, $product->price);
        $this->assertSame(25, $product->stock);
        $this->assertFalse((bool) $product->is_featured);
    }

    public function test_validation_returns_indonesian_error_messages(): void
    {
        ['admin' => $admin] = $this->seedAccountsAndProducts();
        $existing = Product::firstOrFail();

        $response = $this->actingAs($admin)->post('/admin/products', [
            'name' => '',
            'category' => '',
            'price' => -5,
            'stock' => -1,
        ]);

        $response->assertSessionHasErrors([
            'name' => 'Nama produk wajib diisi.',
            'category' => 'Kategori wajib diisi.',
            'price' => 'Harga minimal 0.',
            'stock' => 'Stok minimal 0.',
        ]);

        $duplicateResponse = $this->actingAs($admin)->post('/admin/products', [
            'name' => $existing->name,
            'category' => 'Aksesoris',
            'price' => 10000,
            'stock' => 5,
        ]);

        $duplicateResponse->assertSessionHasErrors([
            'name' => 'Nama produk sudah digunakan, silakan pilih nama lain.',
        ]);
    }

    public function test_only_admin_can_delete_product_and_see_delete_button(): void
    {
        ['admin' => $admin, 'staf' => $staf] = $this->seedAccountsAndProducts();
        $product = Product::firstOrFail();

        $this->actingAs($staf)
            ->get('/admin/products')
            ->assertOk()
            ->assertDontSee('data-bs-target="#deleteModal"', false);

        $this->actingAs($staf)
            ->delete(route('admin.products.destroy', $product))
            ->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $product->id]);

        $this->actingAs($admin)
            ->get('/admin/products')
            ->assertOk()
            ->assertSee('data-bs-target="#deleteModal"', false);

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success', "Produk {$product->name} berhasil dihapus.");

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_catat_aktivitas_middleware_logs_user_email_and_path(): void
    {
        ['staf' => $staf] = $this->seedAccountsAndProducts();

        Log::shouldReceive('info')
            ->once()
            ->withArgs(function (string $message, array $context) use ($staf): bool {
                return str_contains($message, $staf->email)
                    && str_contains($message, 'admin/products')
                    && ($context['email'] ?? null) === $staf->email
                    && ($context['path'] ?? null) === 'admin/products';
            });

        $this->actingAs($staf)->get('/admin/products')->assertOk();
    }
}
