# Pertemuan 2 — Catatan

## Yang sudah selesai

- Tabel: service\_categories, services, branch\_service\_prices, payment\_methods, customers

- Model dan relasi

- Seeder: 4 kategori, 9 layanan, 2 harga cabang SMD, 5 metode bayar, 5 pelanggan

- PricingService (prioritas harga cabang > base\_price)

- CRUD master data dan pelanggan

- Akses master data: owner/admin\_cabang; pelanggan: semua role

- Menu sidebar master data

- Feature test PricingServiceTest

## Catatan teknis

- Uang disimpan sebagai BIGINT integer rupiah.

- Harga cabang tidak boleh tumpang tindih untuk kombinasi cabang dan layanan.

- Pertemuan 3 akan menyimpan snapshot harga di order\_items.