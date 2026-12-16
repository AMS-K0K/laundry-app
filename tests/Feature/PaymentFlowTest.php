<?php
namespace Tests\Feature;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Service;
use App\Models\User;
use App\Services\ItemStatusService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;
    protected User $kasir;
    protected Branch $bjm;
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->kasir = User::where('email', 'kasir.bjm@laundry.test')->first();
        $this->bjm = Branch::where('code', 'BJM')->first();
        $this->actingAs($this->kasir);
        session(['active_branch_id' => $this->bjm->id]);
    }
    private function makeOrder(int $qty = 3): Order
    {
        $customer = Customer::first();
        $service = Service::where('code', 'KIL-CS')->first();
        $this->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['service_id' => $service->id, 'quantity' => $qty]],
        ]);
        return Order::latest('id')->first();
    }
    private function cashMethod(): PaymentMethod
    {
        return PaymentMethod::where('code', 'CASH')->first();
    }
    private function openCashSession(int $opening = 100_000): CashSession
    {
        $this->post('/cash-sessions', ['opening_balance' => $opening]);
        return CashSession::where('kasir_id', $this->kasir->id)
            ->where('status', CashSession::STATUS_OPEN)->first();
    }
    public function test_partial_payment_updates_status(): void
    {
        $this->openCashSession();
        $order = $this->makeOrder(3); // 24.000
        $this->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->cashMethod()->id,
            'amount' => 10000,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();
        $order->refresh();
        $this->assertSame(Order::PAYMENT_PARTIAL, $order->payment_status);
        $this->assertSame(10000, $order->paidAmount());
    }
    public function test_full_payment_updates_status(): void
    {
        $this->openCashSession();
        $order = $this->makeOrder(3);
        $this->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->cashMethod()->id,
            'amount' => $order->total_amount,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $order->refresh();
        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertTrue($order->isFullyPaid());
    }
    public function test_idempotency_prevents_duplicate(): void
    {
        $this->openCashSession();
        $order = $this->makeOrder(3);
        $key = (string) Str::uuid();
        $payload = [
            'payment_method_id' => $this->cashMethod()->id,
            'amount' => 10000,
            'idempotency_key' => $key,
        ];
        $this->post("/orders/{$order->id}/payments", $payload);
        $this->post("/orders/{$order->id}/payments", $payload);
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
    }
    public function test_rejects_overpayment(): void
    {
        $this->openCashSession();
        $order = $this->makeOrder(3);
        $this->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->cashMethod()->id,
            'amount' => $order->total_amount + 1,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('amount');
    }
    public function test_cash_payment_requires_open_session(): void
    {
        $order = $this->makeOrder(3);
        // sengaja tidak buka sesi
        $this->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->cashMethod()->id,
            'amount' => 10000,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('cash_session');
        $this->assertSame(0, Payment::where('order_id', $order->id)->count());
    }
    public function test_non_cash_payment_does_not_require_session(): void
    {
        $order = $this->makeOrder(3);
        $qris = PaymentMethod::where('code', 'QRIS')->first();
        $this->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $qris->id,
            'amount' => 10000,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
    }
    public function test_close_session_calculates_difference(): void
    {
        $session = $this->openCashSession(100_000);
        $order = $this->makeOrder(3);
        $this->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->cashMethod()->id,
            'amount' => $order->total_amount, // 24.000
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $this->post("/cash-sessions/{$session->id}/close", [
            'actual_balance' => 124_000 - 500, // kurang 500
        ]);
        $session->refresh();
        $this->assertSame(CashSession::STATUS_CLOSED, $session->status);
        $this->assertSame(124_000, $session->expected_balance);
        $this->assertSame(123_500, $session->actual_balance);
        $this->assertSame(-500, $session->difference_amount);
    }
    public function test_handover_requires_paid(): void
    {
        $this->openCashSession();
        $order = $this->makeOrder(3);
        // Bawa sampai ready
        $item = $order->items->first();
        $service = app(ItemStatusService::class);
        while ($next = $service->nextStage($item->fresh())) {
            $service->transition($item->fresh(), $next);
        }
        $order->refresh();
        $this->assertSame(Order::STATUS_READY, $order->status);
        // Belum bayar → handover gagal
        $this->post("/production/orders/{$order->id}/handover")
            ->assertSessionHas('error');
        $this->assertSame(Order::STATUS_READY, $order->fresh()->status);
        // Bayar lunas → handover sukses
        $this->post("/orders/{$order->id}/payments", [
            'payment_method_id' => $this->cashMethod()->id,
            'amount' => $order->total_amount,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $this->post("/production/orders/{$order->id}/handover")
            ->assertRedirect(route('orders.show', $order));
        $this->assertSame(Order::STATUS_COMPLETED, $order->fresh()->status);
    }
    public function test_cannot_close_other_kasir_session(): void
    {
        $session = $this->openCashSession();
        $kasirSmd = User::where('email', 'kasir.smd@laundry.test')->first();
        $smd = Branch::where('code', 'SMD')->first();
        $this->actingAs($kasirSmd);
        session(['active_branch_id' => $smd->id]);
        $this->post("/cash-sessions/{$session->id}/close",
            ['actual_balance' => 100_000])
            ->assertStatus(403);
    }
}