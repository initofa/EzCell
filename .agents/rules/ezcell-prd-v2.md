---
description: Aturan arsitektur, bisnis (K1-K10), keamanan (R1-R13), dan stack teknologi terkunci EzCell PRD v2.0
---

# EzCell PRD v2.0 — Workspace Engineering Rules

## Stack Teknologi Terkunci
- **Backend:** Laravel 13, PHP 8.4+, Laravel Breeze (Blade), Laravel Socialite, Spatie Laravel Permission (RBAC), Laravel Sanctum (stateful cookie + CSRF untuk `/api/v1`), Midtrans PHP SDK.
- **Frontend:** Blade Components (`x-glass-card`, `x-status-stepper`, `x-capacity-badge`, `x-toast`, `x-modal`), Tailwind CSS, Alpine.js, Leaflet.js + Nominatim OSM (dengan header `User-Agent` & debounce).
- **Database & Storage:** MySQL (lokal Laragon) / Supabase PostgreSQL (produksi) + Supabase S3-compatible Private Bucket.
- **Deployment:** Vercel Serverless (`api/index.php`, `vercel.json`).

## Keputusan Bisnis Terkunci (K1–K10)
- **K1 (Bagi Hasil & Integer Rupiah):** 100% kalkulasi uang di backend memakai integer Rupiah. `platform_service_fee = 5000`, `total_amount = service_fee + sparepart_fee + delivery_fee + 5000`, `platform_fee = floor(0.10 * service_fee) + 5000`, `technician_earning = total_amount - platform_fee`.
- **K2 (Waktu Bayar):** Customer membayar setelah perbaikan selesai dan foto QC diunggah (`qc_photo` terisi pada `DIPROSES` Tahap B).
- **K3 (Ongkir PP):** Drop-off = `0`. Pickup & Delivery = `ceil(max(8000, round(distance_km * 3000)) / 500) * 500`.
- **K4 (Pelepasan Slot Idempoten):** Slot teknisi dilepas tepat 1x (`slot_released_at`) ketika webhook Midtrans `settlement` diterima DAN teknisi mengonfirmasi perangkat kembali.
- **K5 (Timeout 10 Menit):** Menggunakan `expires_at = now() + 10 min` dengan *lazy expiration check* saat endpoint/halaman order diakses.
- **K6 (Tolak Estimasi):** Tanpa penalti; status `DIBATALKAN`; slot dilepas setelah perangkat dikonfirmasi kembali.
- **K7 (Bayar Ulang Snap):** Relasi `payments` tetap `hasOne`; retry memperbarui `midtrans_order_id` dengan suffix unik (mis. `-R2`).
- **K8 (Google OAuth):** Khusus role `customer` dengan email Google terverifikasi; `teknisi` wajib form reguler + dokumen workshop.
- **K9 (Komplain):** Disimpan pada tabel `complaints` dan ditangani Admin.
- **K10 (Kardinalitas Foto):** `problem_photo` dan `qc_photo` tunggal (nullable path) di private bucket, disajikan via controller berotorisasi Policy.

## Aturan Teknis & Keamanan (R1–R13)
- Aktifkan `Model::preventLazyLoading()` di development & testing agar 0 query N+1.
- Kunci kuota teknisi maks 2 order aktif dengan `DB::transaction()` + `lockForUpdate()` + `WHERE active_orders_count < 2` + `CHECK (active_orders_count BETWEEN 0 AND 2)`.
- Hanya endpoint webhook Midtrans bervalidasi hash `SHA-512` yang boleh mengubah status pembayaran menjadi `settlement`.
- Semua email SMTP dikirim sinkron dalam `try-catch` dengan timeout singkat (5–8 detik) agar tidak terpotong di Vercel Serverless.
- Wajib mencatat `pdp_consent_at` saat registrasi dan menyediakan fitur anonimisasi PII sesuai UU PDP.
