<?php

return [
    /*
    | Disk privat untuk foto kerusakan, foto QC, dan dokumen teknisi (R1, R12).
    | Lokal: "local" (storage/app/private). Produksi Vercel: "supabase".
    */
    'private_disk' => env('EZCELL_PRIVATE_DISK', 'local'),

    // K5: batas waktu respons teknisi (menit)
    'response_timeout_minutes' => (int) env('EZCELL_RESPONSE_TIMEOUT', 10),

    // Radius pencarian teknisi (km)
    'max_radius_km' => (float) env('EZCELL_MAX_RADIUS_KM', 15),

    // Masa garansi digital (hari)
    'warranty_days' => (int) env('EZCELL_WARRANTY_DAYS', 30),

    // R10: Nominatim wajib memakai identitas aplikasi
    'nominatim_user_agent' => env('NOMINATIM_USER_AGENT', 'EzCell/2.0 (kontak@ezcell.test)'),

    // Titik tengah peta default (Bandung)
    'map_default' => ['lat' => -6.9147, 'lng' => 107.6098],
];
