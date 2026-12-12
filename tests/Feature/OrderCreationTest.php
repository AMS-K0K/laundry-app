<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function actingKasir(string $email, string $branchCode): void
    {
        $user = User::where('email', $email)->firstOrFail();
        $branch = Branch::where('code', $branchCode)->firstOrFail();

        $this->actingAs($user);
        session(['active_branch_id' => $branch->id]);
    }

    private function actingKasirBjm(): void
    {
        $this->actingKasir('kasir.bjm@laundry.test', 'BJM');
    }

    private function kiloan(): Service
    {
        return Service::where('code', 'KIL-CS')->firstOrFail();
    }

    private function postOrder(float $qty)
    {
        return $this->post('/orders', [
            'customer_id' => Customer::firstOrFail()->id,
            'items' => [['service_id' => $this->kiloan()->id, 'quantity' => $qty]],
        ]);
    }

    public function test_creates_order_and_snapshots_price(): void
    {
        $this->actingKasirBjm();
        $this->postOrder(3)->assertRedirect();

        $order = Order::latest('id')->firstOrFail();

        $this->assertStringStartsWith('LDR-BJM-', $order->order_number);
        $this->assertSame(24000, $order->total_amount);
        $this->assertCount(1, $order->items);
        $this->assertSame('Cuci Setrika Kiloan', $order->items[0]->service_name_snapshot);
        $this->assertSame('kg', $order->items[0]->unit_snapshot);
        $this->assertSame(8000, $order->items[0]->unit_price);
    }

    public function test_old_order_price_unchanged_when_master_price_changes(): void
    {
        $this->actingKasirBjm();
        $this->postOrder(3);
        $order = Order::latest('id')->firstOrFail();

        $this->kiloan()->update(['base_price' => 15000]);
        $order->refresh();

        $this->assertSame(24000, $order->total_amount);
        $this->assertSame(8000, $order->items[0]->unit_price);
    }

    public function test_rejects_quantity_below_minimum(): void
    {
        $this->actingKasirBjm();

        $this->postOrder(1)->assertSessionHasErrors('items');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_rejects_quantity_not_multiple_of_step(): void
    {
        $this->actingKasirBjm();

        $this->postOrder(2.25)->assertSessionHasErrors('items');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_number_increments(): void
    {
        $this->actingKasirBjm();
        $this->postOrder(2);
        $this->postOrder(2);

        $orders = Order::orderBy('id')->get();

        $this->assertCount(2, $orders);
        $this->assertStringEndsWith('-000001', $orders[0]->order_number);
        $this->assertStringEndsWith('-000002', $orders[1]->order_number);
    }

    public function test_cannot_view_order_from_other_branch(): void
    {
        $this->actingKasirBjm();
        $this->postOrder(3);
        $order = Order::latest('id')->firstOrFail();

        $this->actingKasir('kasir.smd@laundry.test', 'SMD');

        $this->get("/orders/{$order->id}")->assertStatus(403);
        $this->get("/orders/{$order->id}/print")->assertStatus(403);
    }

    public function test_rejects_inactive_service(): void
    {
        $this->actingKasirBjm();
        $this->kiloan()->update(['is_active' => false]);

        $this->postOrder(3)->assertSessionHasErrors('items');
        $this->assertDatabaseCount('orders', 0);
    }
}