# EzCell Design System (`DESIGN.md`)

Sistem desain terkunci untuk **EzCell — Platform Marketplace Jasa Perbaikan HP & Laptop On-Demand**. Seluruh halaman Blade, komponen reusable, dan mockup wajib mengikuti token dan aturan ini.

## 1. Arah Estetika
- **Tema Utama:** Optical Liquid Glass (biru safir OKLCH) dengan tata letak **Asymmetric 12-Column Bento Grid**.
- **Anti-AI-Slop Floor (Wajib 0 FAIL di `sloplint.mjs`):**
  - Dilarang bola blur melayang / neon aurora, gradasi ungu-ke-biru, *card-inside-card*, *eyebrow* di atas judul, *em-dash* (`—`), *middle dot* (`•`), emoji sebagai ikon, dan *tracked caps*.
  - Pemisahan isi di dalam tile memakai *surface ladder*: garis rambut `1px` (`--glass-divider`), `<ul class="ledger-list">`, dan `<dl class="dl-grid">`.
  - Fokus keyboard (`:focus-visible`) tampil instan dengan `outline: 2px solid var(--focus-color)` (tidak pernah ditransisikan).

## 2. Tipografi (Maksimal 3 Bobot: `400`, `600`, `700`)
- **Display (`--font-display`):** `Bricolage Grotesque` (`600`, `700`), `text-wrap: balance`, `overflow-wrap: break-word`.
- **Body (`--font-body`):** `Instrument Sans` (`400`, `600`, `700`), `text-wrap: pretty`, base `16px`.
- **Kode & ID (`--font-mono`):** `IBM Plex Mono` (`600`) khusus elemen `<code>` (kode pesanan `ORD-...`, sertifikat `WRT-...`, koordinat).
- Seluruh nominal Rupiah, jarak km, timer, dan kuota wajib `font-variant-numeric: tabular-nums`.

## 3. Sistem Warna OKLCH (Anchor Hue `252deg`)
- Seluruh warna dideklarasikan di `resources/css/tokens.css` (Light *Glacial Mist* dan Dark *Deep Sapphire*).
- Tidak ada warna literal (`#fff`, `#000`, `rgba(...)`) di luar `tokens.css`.
- Kontras teks terhadap permukaan kaca wajib >= `4.5:1` (WCAG AA) pada kedua mode.

## 4. Komponen Blade Reusable (PRD Modul 1)
1. `<x-glass-card>` — Tile Liquid Glass 1 lapisan dengan variasi `default`, `hero`, `tinted`, `sapphire`.
2. `<x-status-stepper>` — Pelacakan visual 6 status utama (`DIAJUKAN` s.d. `BERGARANSI`) + `DIBATALKAN`.
3. `<x-capacity-badge>` — Indikator kuota teknisi real-time (`0/2`, `1/2`, `2/2`).
4. `<x-modal>` — Dialog kaca berlapis untuk Midtrans Snap, Komplain, dan Anonimisasi UU PDP.
5. `<x-toast>` — Notifikasi status ringan di sudut layar (`aria-live="polite"`).

## 5. Stack Frontend Resmi (PRD v2.0)
- **Laravel 13 Blade** + **Tailwind CSS** + **Alpine.js 3** + **Leaflet.js 1.9** (peta interaktif + Nominatim OSM debounce).
- Responsif *mobile-first* mulai lebar `360px` hingga `1920px` dengan `overflow-x: clip`.
