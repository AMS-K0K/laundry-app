<?php
namespace App\Http\Controllers;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Services\BranchContext;
use App\Services\PaymentService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class PaymentController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private PaymentService $paymentService,
    ) {}
    public function create(Order $order)
    {
        $this->guardOrderAccess($order);
        if (in_array($order->status, [Order::STATUS_CANCELLED], true)) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Order dibatalkan; tidak dapat menerima pembayaran.');
        }
        $order->load(['customer', 'payments.paymentMethod', 'payments.receivedBy']);
        $remaining = $order->remainingAmount();
        return view('payments.create', [
            'order' => $order,
            'remaining' => $remaining,
            'methods' => PaymentMethod::where('is_active', true)
                ->orderBy('sort_order')->orderBy('name')->get(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }
    public function store(StorePaymentRequest $request, Order $order)
    {
        $this->guardOrderAccess($order);
        try {
            $payment = $this->paymentService->recordPayment(
                $order,
                $request->validated(),
                auth()->id()
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
        return redirect()->route('orders.show', $order)
            ->with('success', 'Pembayaran ' . $payment->payment_number . ' sebesar Rp '
                . number_format($payment->amount, 0, ',', '.') . ' berhasil dicatat.');
    }
    private function guardOrderAccess(Order $order): void
    {
        if (!$this->branchContext->userCanAccess($order->branch_id)) {
            abort(403, 'Anda tidak memiliki akses ke order ini.');
        }
    }
}