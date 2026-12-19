# Pertemuan 5 — Catatan



## Yang sudah selesai

- Tabel: cash\_sessions, payment\_sequences, payments

- Model: CashSession, Payment, PaymentSequence

- PaymentNumberGenerator (PAY-{KODE}-{YYYYMMDD}-{NNNNNN})

- PaymentService: recordPayment (lockForUpdate, idempotency, anti-overpayment), refreshPaymentStatus

- CashSessionService: open, close, requireOpenSession

- Controller: PaymentController, CashSessionController

- Views: form pembayaran, halaman Sesi Kas, form tutup kasir

- Order show: panel pembayaran + riwayat

- Handover: gate lunas

- Feature test: 9 kasus



## Aturan kunci

- Status pembayaran order dihitung dari jumlah payments sukses.

- Idempotency key mencegah duplikasi pada retry.

- Cash payment wajib sesi kas terbuka.

- Transfer/QRIS tidak butuh sesi kas.

- Overpayment ditolak.

- Hanya pemilik sesi yang boleh menutup.



## TODO pertemuan berikutnya

- Laporan penjualan, per cabang, per layanan, per metode bayar

- Dashboard owner dan cabang

- Piutang korporat (bila diperlukan)