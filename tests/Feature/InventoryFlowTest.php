<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InventoryFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    private function customer(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findByName('customer', 'web'));
        return $user;
    }

    private function product(int $quantity = 0): Product
    {
        $category = Category::create(['name' => 'Buku ' . uniqid(), 'image' => 'book.png']);
        $supplier = Supplier::create(['name' => 'Supplier ' . uniqid(), 'telp' => '0812345', 'address' => 'Bali']);
        $product = Product::create([
            'category_id' => $category->id, 'supplier_id' => $supplier->id,
            'name' => 'Produk ' . uniqid(), 'description' => 'Produk uji', 'unit' => 'pcs', 'image' => 'product.png',
        ]);
        if ($quantity > 0) {
            $product->stocks()->create(['type' => 'in', 'quantity' => $quantity]);
        }
        return $product;
    }

    public function test_public_pages_and_login_redirect(): void
    {
        $product = $this->product(10);
        $this->get('/')->assertOk();
        $this->get('/home')->assertRedirect('/');
        $this->get(route('category.index'))->assertOk();
        $this->get(route('category.show', $product->category->slug))->assertOk();
        $this->get(route('product.index'))->assertOk();
        $this->get(route('product.show', $product->slug))->assertOk();
        $this->get(route('password.request'))->assertOk();
        $this->post(route('login'), ['email' => 'admin@dev.com', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_checkout_reduces_stock_and_deletes_only_processed_cart(): void
    {
        $user = $this->customer();
        $other = $this->customer();
        $product = $this->product(10);
        $this->assertTrue(Schema::hasColumn('transaction_details', 'transaction_id'));
        $other->carts()->create(['product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($user)->post(route('cart.store', $product))->assertRedirect(route('cart.index'));
        $cart = $user->carts()->firstOrFail();
        $this->put(route('cart.update', $cart), ['quantity' => 4])->assertRedirect();
        $this->get(route('cart.index'))->assertOk();
        $this->post(route('transaction.store'))->assertRedirect(route('home'));
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('transaction_details', ['product_id' => $product->id, 'quantity' => 4]);
        $this->assertDatabaseHas('stocks', ['product_id' => $product->id, 'type' => 'out', 'quantity' => 4]);
        $this->assertDatabaseMissing('carts', ['user_id' => $user->id]);
        $this->assertDatabaseHas('carts', ['user_id' => $other->id]);
        $this->post(route('transaction.store'))->assertRedirect();
        $this->assertDatabaseCount('transactions', 1);
        $this->get(route('apps.transaction'))->assertOk()->assertSee(Transaction::first()->invoice);
    }

    public function test_insufficient_stock_preserves_cart_and_other_user_cannot_edit_it(): void
    {
        $owner = $this->customer();
        $other = $this->customer();
        $product = $this->product(2);
        $cart = $owner->carts()->create(['product_id' => $product->id, 'quantity' => 3]);
        $this->actingAs($other)->put(route('cart.update', $cart), ['quantity' => 1])->assertForbidden();
        $this->delete(route('cart.destroy', $cart))->assertForbidden();
        $this->actingAs($owner)->post(route('transaction.store'))->assertRedirect();
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'quantity' => 3]);
        $this->assertDatabaseMissing('stocks', ['type' => 'out']);
    }

    public function test_order_verification_and_completion_are_separate_actions(): void
    {
        $customer = $this->customer();
        $admin = User::where('email', 'admin@dev.com')->firstOrFail();
        $product = $this->product();
        $this->actingAs($customer)->post(route('apps.orders.store'), ['product_id' => $product->id, 'quantity' => 3])->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->actingAs($admin)->get(route('apps.orders.index'))->assertOk();
        $this->put(route('apps.orders.update', $order), ['action' => 'verify'])->assertRedirect();
        $this->put(route('apps.orders.update', $order), ['action' => 'verify'])->assertStatus(409);
        $this->assertDatabaseCount('stocks', 0);
        $this->get(route('apps.orders.index'))->assertOk();
        $this->put(route('apps.orders.update', $order), ['action' => 'complete'])->assertRedirect();
        $this->put(route('apps.orders.update', $order), ['action' => 'complete'])->assertStatus(409);
        $this->assertSame(OrderStatus::Success, $order->fresh()->status);
        $this->assertDatabaseCount('stocks', 1);
        $this->assertDatabaseHas('stocks', ['product_id' => $product->id, 'type' => 'in', 'quantity' => 3]);
    }

    public function test_report_with_opening_stock_and_product_without_stock(): void
    {
        $product = $this->product();
        $empty = $this->product();
        $product->stocks()->create(['type' => 'in', 'quantity' => 10])->forceFill(['created_at' => now()->subDays(3)])->save();
        $product->stocks()->create(['type' => 'out', 'quantity' => 4])->forceFill(['created_at' => now()->subDay()])->save();
        $admin = User::where('email', 'admin@dev.com')->firstOrFail();
        $this->actingAs($admin)->get(route('apps.dashboard'))->assertOk();
        $this->get(route('apps.reports.filter', ['product' => 'all', 'from_date' => now()->subDays(2)->toDateString(), 'to_date' => now()->toDateString()]))
            ->assertOk()->assertViewHas('first_stock', fn ($stocks) => (float) $stocks[$product->id]['stok'] === 10.0 && !isset($stocks[$empty->id]));
    }

    public function test_customer_cannot_delete_permission_or_supplier(): void
    {
        $customer = $this->customer();
        $product = $this->product();
        $permission = \Spatie\Permission\Models\Permission::firstOrFail();
        $this->actingAs($customer)->delete(route('apps.permissions.destroy', $permission))->assertForbidden();
        $this->delete(route('apps.suppliers.destroy', $product->supplier))->assertForbidden();
    }
}
