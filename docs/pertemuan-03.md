# Pertemuan 3 — Catatan

## Yang sudah selesai

- Tabel: order\_sequences, orders, order\_items (dengan snapshot harga)

- Model: Order, OrderItem, OrderSequence (+ relasi di Customer/Branch)

- Service: OrderNumberGenerator (row lock, format LDR-{KODE}-{YYYYMMDD}-{000001})

- Controller: OrderController (index, create, store, show, print)

- Form Request: StoreOrderRequest

- Halaman: daftar order, form order (Alpine.js), detail, cetak nota 58mm

- Validasi server: minimum\_quantity, quantity\_step, service aktif

- Pembuatan order dalam DB::transaction()

- Feature test: OrderCreationTest (7 kasus)

## Aturan kunci

- Harga dihitung server, bukan browser.

- Snapshot tersimpan di order\_items (nama, unit, harga).

- Akses order dibatasi branch scope.

## TODO pertemuan berikutnya

- Status item & antrean produksi (P4)

- Pembayaran DP/pelunasan (P5)