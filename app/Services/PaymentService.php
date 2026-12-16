<?php
namespace App\Services;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class PaymentService
{
    public function __construct(
        private PaymentNumberGenerator $numberGenerator,
        private CashSessionService $cashSessionService,
    ) {}
    /**
     * Catat pembayaran untuk sebuah order.
     * - Wajib dalam transaksi DB dan lockForUpdate pada order.
     * - Tolak overpayment.
     * - Untuk tunai, wajib ada sesi kas terbuka.
     * - Idempotent terhadap key yang sama.
     */
    public function recordPayment(Order $order, array $data, int $userId): Payment
    {
        $key = $data['idempotency_key'] ?? null;
        if (!$key) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Kunci idempotency wajib ada.',
            ]);
        }
        // Cek cepat: jika key sudah ada, kembalikan baris lama.
        if ($existing = Payment::where('idempotency_key', $key)->first()) {
            return $existing;
        }
        try {
            return DB::transaction(function () use ($order, $data, $userId, $key) {
                /** @var Order $locked */
                $locked = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();
                if (in_array($locked->status, [Order::STATUS_CANCELLED], true)) {
                    throw ValidationException::withMessages([
                        'amount' => 'Order dibatalkan; tidak dapat menerima pembayaran.',
                    ]);
                }
                $method = PaymentMethod::where('is_active', true)
                    ->findOrFail($data['payment_method_id']);
                $amount = (int) $data['amount'];
                if ($amount <= 0) {
                    throw ValidationException::withMessages([
                        'amount' => 'Nominal harus lebih dari nol.',
                    ]);
                }
                $paid = $locked->paidAmount();
                $remaining = max(0, (int) $locked->total_amount - $paid);
                if ($remaining === 0) {
                    throw ValidationException::withMessages([
                        'amount' => 'Order ini sudah lunas.',
                    ]);
                }
                if ($amount > $remaining) {
                    throw ValidationException::withMessages([
                        'amount' => 'Nominal melebihi sisa tagihan (Rp '
                            . number_format($remaining, 0, ',', '.') . ').',
                    ]);
                }
                $cashSessionId = null;
                if ($method->type === 'cash') {
                    $cashSessionId = $this->cashSessionService
                        ->requireOpenSession($locked->branch_id, $userId)->id;
                }
                $payment = Payment::create([
                    'order_id' => $locked->id,
                    'branch_id' => $locked->branch_id,
                    'payment_method_id' => $method->id,
                    'cash_session_id' => $cashSessionId,
                    'payment_number' => $this->numberGenerator->generate($locked->branch_id),
                    'amount' => $amount,
                    'paid_at' => now(),
                    'reference_number' => $data['reference_number'] ?? null,
                    'status' => Payment::STATUS_SUCCESS,
                    'idempotency_key' => $key,
                    'notes' => $data['notes'] ?? null,
                    'received_by' => $userId,
                ]);
                $this->refreshPaymentStatus($locked);
                return $payment;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Race: request lain menyisipkan dengan key yang sama lebih dulu.
            return Payment::where('idempotency_key', $key)->firstOrFail();
        }
    }
    /**
     * Rekonsiliasi status pembayaran dari jumlah pembayaran sukses.
     */
    public function refreshPaymentStatus(Order $order): void
    {
        $paid = $order->paidAmount();
        $status = match (true) {
            $paid <= 0 => Order::PAYMENT_UNPAID,
            $paid >= (int) $order->total_amount => Order::PAYMENT_PAID,
            default => Order::PAYMENT_PARTIAL,
        };
        if ($order->payment_status !== $status) {
            $order->update(['payment_status' => $status]);
        }
    }
}