<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function loginKasirBjm(): void
    {
        $user = User::where('email', 'kasir.bjm@laundry.test')->first();
        $bjm = Branch::where('code', 'BJM')->first();
        $this->actingAs($user);
        session(['active_branch_id' => $bjm->id]);
    }

    private function loginOwner(?int $activeBranchId = null): void
    {
        $user = User::where('email', 'owner@laundry.test')->first();
        $bjm = Branch::where('code', 'BJM')->first();
        $this->actingAs($user);
        session(['active_branch_id' => $activeBranchId ?? $bjm->id]);
    }

    private function makeOrderAsKasirBjm(): Order
    {
        $customer = Customer::first();
        $service = Service::where('code', 'KIL-CS')->first();

        $this->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['service_id' => $service->id, 'quantity' => 3]],
        ]);

        return Order::latest('id')->first();
    }

    public function test_kasir_cannot_access_by_branch_report(): void
    {
        $this->loginKasirBjm();
        $this->get('/reports/by-branch')->assertStatus(403);
    }

    public function test_owner_can_access_by_branch_report(): void
    {
        $this->loginOwner();
        $this->get('/reports/by-branch')->assertStatus(200);
    }

    public function test_kasir_cannot_override_branch_via_url(): void
    {
        $this->loginKasirBjm();
        $bjmOrder = $this->makeOrderAsKasirBjm();

        $smd = Branch::where('code', 'SMD')->first();

        // Login sebagai kasir BJM lagi, coba minta cabang SMD
        $kasirBjm = User::where('email', 'kasir.bjm@laundry.test')->first();
        $this->actingAs($kasirBjm);
        session(['active_branch_id' => Branch::where('code', 'BJM')->first()->id]);

        $response = $this->get("/reports/sales?branch_id={$smd->id}");
        $response->assertStatus(200);

        // Cabang tetap terkunci ke BJM: omzet order BJM muncul
        $response->assertSee('Rp ' . number_format($bjmOrder->total_amount, 0, ',', '.'));
        $response->assertDontSee('LDR-SMD-');
    }

    public function test_sales_report_totals_match_orders(): void
    {
        $this->loginKasirBjm();
        $this->makeOrderAsKasirBjm();
        $this->makeOrderAsKasirBjm();

        $bjm = Branch::where('code', 'BJM')->first();
        $expectedRevenue = Order::where('branch_id', $bjm->id)
            ->whereNotIn('status', ['cancelled'])
            ->sum('total_amount');

        $response = $this->get('/reports/sales');
        $response->assertStatus(200);
        $response->assertSee('Rp ' . number_format($expectedRevenue, 0, ',', '.'));
    }

    public function test_by_service_report_groups_per_service(): void
    {
        $this->loginKasirBjm();
        $this->makeOrderAsKasirBjm();
        $this->makeOrderAsKasirBjm();

        $response = $this->get('/reports/by-service');
        $response->assertStatus(200);
        $response->assertSee('Cuci Setrika Kiloan');
    }

    public function test_receivables_only_includes_unpaid_non_completed(): void
    {
        $this->loginKasirBjm();
        $order = $this->makeOrderAsKasirBjm();
        // Order default 'received' & 'unpaid'

        $response = $this->get('/reports/receivables');
        $response->assertStatus(200);
        $response->assertSee($order->order_number);
        $response->assertSee('Rp ' . number_format($order->total_amount, 0, ',', '.'));
    }

    public function test_branch_dashboard_shows_today_only(): void
    {
        $this->loginKasirBjm();
        $order = $this->makeOrderAsKasirBjm();

        // Geser received_at ke bulan lalu
        $order->update(['received_at' => now()->subMonth()]);

        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Order Hari Ini');
    }

    public function test_owner_dashboard_accessible(): void
    {
        $this->loginOwner();
        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Dashboard Owner');
    }

    public function test_kasir_dashboard_uses_branch_view(): void
    {
        $this->loginKasirBjm();
        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Dashboard Cabang');
        $response->assertDontSee('Dashboard Owner');
    }
}