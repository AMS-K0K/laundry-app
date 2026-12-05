<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    private function priceFor(string $branchCode): int
    {
        $branch = Branch::where('code', $branchCode)->firstOrFail();
        $service = Service::where('code', 'KIL-CS')->firstOrFail();

        return app(PricingService::class)->priceFor($branch->id, $service->id);
    }

    private function addBjmPrice($from, $until): void
    {
        BranchServicePrice::create([
            'branch_id' => Branch::where('code', 'BJM')->firstOrFail()->id,
            'service_id' => Service::where('code', 'KIL-CS')->firstOrFail()->id,
            'price' => 9900,
            'effective_from' => $from,
            'effective_until' => $until,
        ]);
    }

    public function test_uses_branch_price_when_active(): void
    {
        $this->seed();
        $this->assertSame(8800, $this->priceFor('SMD'));
    }

    public function test_falls_back_to_base_price_when_no_branch_price(): void
    {
        $this->seed();
        $this->assertSame(8000, $this->priceFor('BJM'));
    }

    public function test_expired_branch_price_is_ignored(): void
    {
        $this->seed();
        $this->addBjmPrice(now()->subDays(30), now()->subDays(10));
        $this->assertSame(8000, $this->priceFor('BJM'));
    }

    public function test_future_branch_price_is_ignored(): void
    {
        $this->seed();
        $this->addBjmPrice(now()->addDays(10), null);
        $this->assertSame(8000, $this->priceFor('BJM'));
    }
}