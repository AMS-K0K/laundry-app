\# Pertemuan 1 — Catatan



\## Yang sudah selesai

\- Instalasi Laravel + Breeze

\- Tabel: branches, roles, users (role\_id, is\_active), user\_branch

\- Model: Branch, Role, User (relasi)

\- Seeder: RoleSeeder, BranchSeeder, UserSeeder

\- Middleware: SetActiveBranch

\- Service: BranchContext

\- Layout: sidebar, header dengan branch selector

\- Dashboard dasar

\- Route: /dashboard, /branch/switch

\- Feature test: BranchScopeTest



\## Akun demo (kata sandi: password)

\- owner@laundry.test

\- admin.bjm@laundry.test

\- kasir.bjm@laundry.test

\- kasir.smd@laundry.test

\- operator.bjm@laundry.test



\## Catatan

\- Branch scope wajib diterapkan di query berikutnya lewat BranchContext::scope().

\- Menu order, produksi, dan pembayaran aktif pada pertemuan berikutnya.

