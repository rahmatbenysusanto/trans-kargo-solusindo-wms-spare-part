# WMS Spare Room — Trans Kargo Solusindo

Warehouse Management System untuk spare part. Laravel 12 + Blade (Vuexy admin template), MySQL, jQuery/Bootstrap 5. Bukan SPA — semua halaman server-rendered, aksi (create/cancel) via AJAX JSON lalu reload.

## Orientasi cepat

| Kebutuhan | Baca |
|---|---|
| Fitur per modul + route | `routes/web.php` (grouping per controller) + section di bawah |
| Skema DB, relasi, enum status | `database/migrations/` (44 file) + section "Data model" di bawah |
| Alur bisnis (receiving → put away → outbound → return) | section "Alur bisnis" di bawah |
| Endpoint API mobile | `openapi.yaml` / `dokumentasi_api.json` (sudah lengkap) |

## Peta kode

- `routes/web.php` — semua route web (~single file, dikelompokkan per controller). `routes/api.php` — API mobile.
- `app/Http/Controllers/` — controller per modul. File besar: `InboundController` (1324), `InventoryController` (~1700), `OutboundController` (880), `DashboardController` (998), `AssetGroupController` (620).
- `app/Http/Controllers/Api/` — API JWT: auth, client, inbound, inventory, outbound (read-only).
- `app/Http/Middleware/AuthMiddleware.php` — cek session login web. `JwtMiddleware.php` (alias `jwt`) — JWT HS256 custom, secret = `config('app.key')`.
- `app/Models/` — 24 model, relasi sederhana. Tidak ada service/repository layer kecuali `app/Services/AiChatService.php`.
- `app/Services/AiChatService.php` — AI chat: klasifikasi intent via LLM lalu query parameterized (intent whitelist: stock_check, aging_check, serial_number_lookup, location_status, inbound_status, outbound_summary, inventory_summary, product_history, general_chat).
- `app/Exports/InvoiceExport.php` — export Excel invoice.
- `resources/views/` — Blade per modul. Layout utama `layout/index.blade.php` (Vuexy), chat widget di `components/chat-widget.blade.php`. `inventory/scan.blade.php` = halaman publik mobile (Tailwind CDN, tanpa layout).

## Fitur per modul

Semua route butuh login (`AuthMiddleware`), kecuali `/` (login) dan `/scan/{unique_id}` (publik).

- **Dashboard** (`DashboardController`) — stock overview, summary stock, utilization per client, RMA monitoring, inbound vs return trend, stock monitoring. Data via `dashboardData` AJAX per tipe (`in-stock`, `outbounded`, `write-off`, `rma`).
- **Inbound** (`InboundController`) — receiving (list/detail/create/edit/bulk import/print PDF), approve/cancel, staging, put away (+cancel), Back to WH (`quickReturn`, single & batch), lookup part number. Create bercabang per kategori: spare, faulty, RMA, relokasi, new PO — semua bermuara ke `store()` → `storeDetails()`.
- **Inventory** (`InventoryController`) — list dengan filter per kolom + export Excel/PDF, product summary, stock statement, storage inventory, history, cycle count, write-off, asset group, edit SN, edit part number.
- **Outbound** (`OutboundController`) — list/detail/create per kategori (spare, faulty, RMA, write-off), picker inventory, edit item (tambah/hapus SN), print PDF, **Relokasi** (CRUD + print DN sendiri), cancel relokasi.
- **Invoice** (`InvoiceController`) — CRUD invoice, link many-to-many ke inbound/outbound (`invoice_links`), upload file, export Excel, print PDF.
- **Storage** (`StorageController`) — master zone → rak → bin → level.
- **Master data** — `ClientController`, `BrandController`, `ProductController`, `ProductGroupController`.
- **User & akses** (`UserController`, `MenuController`) — user CRUD, role, assign client, toggle menu per user. Halaman menu diatur via `menu` + `user_has_menu`.
- **Reporting** (`ReportingController`) — stock on hand, movement history (+CSV), utilization.
- **AI Chat** (`AiChatController` + `AiChatService`) — widget chat di layout, endpoint send/conversations/messages/delete. LLM klasifikasi intent → query parameterized → balasan natural.
- **API mobile** (`app/Http/Controllers/Api/`) — `POST /api/auth/login` (JWT), lalu endpoint read-only clients/inbound/inventory/outbound, semua scoped ke `client_ids` dari token.

## Alur bisnis

1. **Receiving** → buat `inbound` + `inbound_detail` (`status = new`, `storage_level_id = null`). Tiap detail menulis `inventory_history` (`type = Receiving`, `inventory_id = null`).
2. **Put Away** → `updatePutAway` isi `storage_level_id`, buat/update `inventory` (satu baris per unit, `unique_id` = WH Asset Number, `status = available`), link `inventory_detail`. Kalau semua detail sudah punya level → `inbound.status = close`.
3. **Outbound** → pilih inventory, `inventory.qty = 0` + status keluar (mis. `Shipped / Outbound`), buat `outbound_detail`, tulis history.
4. **Back to WH** (`quickReturn`) → SN keluar dikembalikan: `qty = 1`, `available`, buat inbound `Spare Return`.
5. **Relokasi** → outbound kategori `Relokasi`, `inventory.status = On Relocation` + `qty = 0`, history mencatat `from_location` → `to_location`. Multi-hop didukung (item `On Relocation` bisa direlokasi lagi). Cancel → status dipulihkan (`available`, atau tetap `On Relocation` bila masih ada relokasi aktif lain).

## Data model

Tabel utama (lihat migration untuk kolom lengkap):

- `inbound` / `inbound_detail` — header + baris barang. Detail soft-deletes. `old_serial_number` menandai RMA/replacement.
- `outbound` / `outbound_detail` — kategori + rute (`from_address`, `pickup_address`, plus PIC `from_contact`/`to_contact` untuk relokasi). `outbound_detail.old_serial_number` = SN lama yang diganti.
- `inventory` / `inventory_detail` — stok per unit. `unique_id` = WH Asset ID (`ymd`+4 digit), `serial_number`, `condition`, `status`, `qty`, `storage_level_id`. Detail menaut balik ke `inbound_detail`.
- Storage: `storage_zone` → `storage_rak` → `storage_bin` → `storage_level`.
- Master: `client`, `brand`, `product` (part_name + brand + group), `product_group`, `user`, `user_clients`, `menu`, `user_has_menu`.
- Audit: `inventory_history` (type/category/reference_number/from_location/to_location/user) dan `inventory_movements` (perpindahan level).
- `invoices` + `invoice_links` (polymorphic ke inbound/outbound), `asset_groups` + `asset_group_items`, `chat_conversations` + `chat_messages`.

## Perintah

```bash
php artisan serve
php artisan migrate --seed        # MenuSeeder + UserMenuSeeder penting (akses menu)
php artisan test                  # hanya test example, tidak ada coverage nyata
./vendor/bin/pint                 # formatter
npm run dev                       # vite, dipakai minim; aset utama di public/assets (Vuexy)
```

DB MySQL (`DB_CONNECTION=mysql`). Query pakai `GET_LOCK()` (put away, asset group) dan `DATE_FORMAT` — **tidak jalan di SQLite**. `phpunit.xml` men-set sqlite `:memory:`; feature test yang menyentuh query MySQL akan gagal.

## Konvensi yang harus diikuti

- **Otorisasi menu**: bukan policy/gate. Akses per user via `user_has_menu` → `Auth::user()->hasMenu('Nama Menu')`. Nama menu persis dari `database/seeders/MenuSeeder.php`. Sembunyikan link di layout DAN cek ulang di controller bila perlu.
- **Scope client**: `$user->isAdminWMS()` → semua client; `Client User` → `$user->getAccessibleClientIds()` (kosong = semua). Pola filter berulang: `whereIn('client_id', $ids)->orWhereNull('client_id')`. Selalu terapkan di query listing, bukan hanya di UI.
- **Role** hanya dua string: `'Admin WMS'`, `'Client User'`. Status user: `'active'`.
- **Aksi mutasi** pakai `DB::beginTransaction()` + `try/catch` + return `response()->json(['status' => bool, 'message' => ...])`. Banyak aksi juga menulis `InventoryHistory` (audit trail).
- **Penomoran**: `generateUniqueId()` = `ymd` + 4 digit sequence (10 char, cek tabrakan di `inventory.unique_id` + `inbound_detail.wh_asset_number`); `generateInboundNumber()` = `000001/RN/WH/XI/2026`; outbound `000001/DN/WH/XI/2026`. Bulan Romawi via `getRomanMonth()`.
- **Serial number**: satu baris inventory = satu unit (`qty` 1/0). Barang keluar → `qty=0` + status berubah, bukan dihapus. Barang kembali (Back to WH) → `qty=1` + `available`.
- **RMA / replacement**: `outbound_detail.old_serial_number` menautkan SN pengganti ke SN lama; `inbound_detail.old_serial_number` untuk return/RMA. Asset Group memakai field ini untuk menyarankan unit terkait.

## Jebakan

- `Inventory.status` campur beberapa penulisan: `available`, `staging`, `On Relocation`, `Shipped / Outbound`, `Out Replacement/ Support`, `Out Loan`, `Out Return`, `Write-off`, `unavailable`. Selalu cek literal yang dipakai di tempat terkait, jangan berasumsi konsisten.
- Picker inventory outbound (`OutboundController::getInventory`) mem-filter status dengan ejaan berbeda dari yang ditulis `storeOutbound` — perubahan status baru bisa menyisakan item muncul di picker. Uji manual setelah ubah status.
- `InboundDetail` soft-deletes; `Inbound`/`Outbound` tidak. `InventoryHistory` tidak punya FK ketat (`inventory_id` boleh null saat receiving).
- Route `/scan/{unique_id}` publik tanpa login.
- Login pakai `username`, bukan email.
- AI butuh `AI_API_KEY` di `.env`; tanpa key fitur chat gagal diam-diam (fallback general_chat).
- `scratch/` berisi script debug ad-hoc, bukan bagian aplikasi. `database/database.sqlite` sisa setup Laravel default.