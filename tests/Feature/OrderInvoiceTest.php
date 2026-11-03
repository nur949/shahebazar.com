<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('Secret#2026'), 'is_admin' => true]);
    }

    private function order(array $item = []): Order
    {
        $order = Order::create([
            'order_number' => 'SB-1001', 'customer_name' => '<b>Rahima</b>', 'phone' => '01700000000', 'address' => 'Baily Road', 'area' => 'inside',
            'subtotal' => 1800, 'discount' => 100, 'bulk_discount' => 0, 'shipping' => 70, 'total' => 1770,
        ]);
        $order->items()->create($item + ['name' => 'Honey', 'variant' => '500 gm', 'price' => 900, 'mrp' => 1000, 'qty' => 2, 'total' => 1800]);

        return $order;
    }

    public function test_the_invoice_shows_mrp_line_discount_and_correct_totals(): void
    {
        $this->actingAs($this->admin())->get(route('admin.orders.invoice', $this->order()))
            ->assertOk()
            ->assertSeeInOrder(['Honey', '2', '500 gm', '1,000', '10%', '1,800'])
            ->assertSeeInOrder(['MRP Total', '2,000', 'Discount Applied', '300', 'Subtotal', '1,700', 'Delivery Fee', '70', 'Total Receivable', '1,770'])
            ->assertSee('&lt;b&gt;Rahima&lt;/b&gt;', false)
            ->assertDontSee('Mushak-6.3');
    }

    public function test_orders_placed_before_mrp_was_saved_show_no_invented_discount(): void
    {
        $this->actingAs($this->admin())->get(route('admin.orders.invoice', $this->order(['mrp' => null])))
            ->assertOk()
            ->assertSeeInOrder(['900', '0%', '1,800'])
            ->assertSeeInOrder(['MRP Total', '1,800', 'Discount Applied', '100', 'Subtotal', '1,700']);
    }

    public function test_the_cart_line_carries_the_list_price_of_the_chosen_variant(): void
    {
        $category = Category::create(['name' => 'Food', 'slug' => 'food', 'is_active' => true]);
        $product = Product::create(['name' => 'Honey', 'slug' => 'honey', 'category_id' => $category->id, 'price' => 500, 'sale_price' => 450, 'stock' => 10, 'is_active' => 1, 'image' => 'x.jpg', 'variants' => ['1 kg|1250|1120']]);

        $plain = Product::create(['name' => 'Salt', 'slug' => 'salt', 'category_id' => $category->id, 'price' => 500, 'sale_price' => 450, 'stock' => 10, 'is_active' => 1, 'image' => 'y.jpg']);

        Cart::add($product, 1, null, '1 kg');
        Cart::add($plain, 1, null, null);
        $lines = Cart::lines()->keyBy(fn ($line) => $line->product->slug);

        $this->assertEquals(1250, $lines['honey']->mrp);
        $this->assertEquals(1120, $lines['honey']->price);
        $this->assertEquals(500, $lines['salt']->mrp);
        $this->assertEquals(450, $lines['salt']->price);
    }
}
