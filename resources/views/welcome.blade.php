<x-layouts.app title="EzCell: Liquid Glass Bento Grid (Laravel 13 + Tailwind + Alpine + Leaflet)">
    <!-- Floating Liquid Glass Studio Bar -->
    <header class="studio-bar" aria-label="Navigasi delapan layar EzCell">
        <div class="studio-bar__inner">
            <a class="studio-brand" href="#screen-1" @click.prevent="navigateTo('screen-1')" aria-label="Beranda EzCell">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="6" y="2" width="12" height="20" rx="3" />
                        <path d="M10 18h4" />
                        <path d="M9.5 9.5 11.5 11.5 14.5 8" />
                    </svg>
                </span>
                <span class="studio-brand__name">EzCell</span>
            </a>

            <nav class="screen-nav" role="tablist" aria-label="Pilih layar MVP">
                @foreach([
                    ['id' => 'screen-1', 'num' => '1', 'label' => 'Landing'],
                    ['id' => 'screen-2', 'num' => '2', 'label' => 'Autentikasi'],
                    ['id' => 'screen-3', 'num' => '3', 'label' => 'Booking'],
                    ['id' => 'screen-4', 'num' => '4', 'label' => 'Radar'],
                    ['id' => 'screen-5', 'num' => '5', 'label' => 'Teknisi'],
                    ['id' => 'screen-6', 'num' => '6', 'label' => 'Diagnosis & QC'],
                    ['id' => 'screen-7', 'num' => '7', 'label' => 'Tracking'],
                    ['id' => 'screen-8', 'num' => '8', 'label' => 'Garansi & Admin'],
                ] as $tab)
                    <button
                        type="button"
                        role="tab"
                        class="screen-pill"
                        :class="{ 'is-active': activeScreen === '{{ $tab['id'] }}' }"
                        :aria-selected="String(activeScreen === '{{ $tab['id'] }}')"
                        @click="navigateTo('{{ $tab['id'] }}')"
                    >
                        <span class="screen-pill__num">{{ $tab['num'] }}</span>
                        {{ $tab['label'] }}
                    </button>
                @endforeach
            </nav>

            <div class="studio-controls">
                <button type="button" class="chrome-btn" :class="{ 'is-active': mobilePreview }" @click="toggleMobilePreview()" aria-label="Pratinjau mobile 390 piksel">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="6" y="2" width="12" height="20" rx="2.5" />
                        <line x1="12" y1="18" x2="12.01" y2="18" />
                    </svg>
                    <span>Mobile</span>
                </button>
                <button type="button" class="chrome-btn" :class="{ 'is-active': darkMode }" @click="toggleTheme()" aria-label="Ganti tema terang dan gelap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                    </svg>
                    <span x-text="darkMode ? 'Terang' : 'Gelap'">Gelap</span>
                </button>
            </div>
        </div>
    </header>

    <main class="app-stage">
        <!-- Running Folio Bar -->
        <div class="folio-bar">
            <div>
                <h1 class="folio-bar__title" x-text="currentMeta.title">Landing Page dan Simulasi Tarif Ongkir</h1>
                <span class="folio-bar__meta" x-text="currentMeta.role">Aktor: Publik</span>
            </div>
            <div class="folio-bar__actions">
                <button class="btn btn--glass btn--sm" type="button" @click="navigateTo('screen-3')">Booking Servis</button>
                <button class="btn btn--glass btn--sm" type="button" @click="navigateTo('screen-2')">Masuk atau Daftar</button>
            </div>
        </div>

        <!-- ================================================================
             LAYAR 1: LANDING PAGE & SIMULASI TARIF ONGKIR
             ================================================================ -->
        <section id="screen-1" x-show="activeScreen === 'screen-1'" aria-labelledby="s1-heading">
            <div class="bento-grid">
                <x-glass-card variant="hero" span="7">
                    <div class="stack-md">
                        <h2 id="s1-heading" class="hero-title">Servis HP dan laptop transparan dari teknisi terdekat.</h2>
                        <p class="lead">
                            Setujui rincian biaya sebelum perbaikan berjalan, periksa bukti foto Quality Control, lalu bayar aman via Midtrans dengan sertifikat garansi digital otomatis.
                        </p>
                        <div class="row-wrap">
                            <button class="btn btn--primary" type="button" @click="navigateTo('screen-3')">Pesan Servis Sekarang</button>
                            <button class="btn btn--glass" type="button" @click="authMode = 'register'; authRole = 'teknisi'; navigateTo('screen-2')">Daftar Mitra Teknisi</button>
                        </div>
                    </div>

                    <hr class="rule" />

                    <div class="bento-sub-3">
                        <div>
                            <strong class="tabular">Batas 2 order</strong>
                            <p class="muted">Kuota teknisi dikunci agar pengerjaan fokus.</p>
                        </div>
                        <div>
                            <strong class="tabular">Rp0 penalti</strong>
                            <p class="muted">Tolak estimasi diagnosis tanpa biaya batal.</p>
                        </div>
                        <div>
                            <strong class="tabular">Garansi digital</strong>
                            <p class="muted">Terbit otomatis setelah pembayaran lunas.</p>
                        </div>
                    </div>
                </x-glass-card>

                <x-glass-card variant="tinted" span="5">
                    <div>
                        <h3 class="tile-title">Simulasi Tarif Ongkir</h3>
                        <p class="muted">Hitung estimasi ongkos kirim pulang pergi sebelum membuat pesanan.</p>
                    </div>

                    <div class="segmented segmented--full" role="group" aria-label="Pilih metode pengantaran">
                        <button type="button" class="segmented__btn" :class="{ 'is-active': simMethod === 'pickup' }" @click="simMethod = 'pickup'">Pickup &amp; Delivery</button>
                        <button type="button" class="segmented__btn" :class="{ 'is-active': simMethod === 'dropoff' }" @click="simMethod = 'dropoff'">Drop-off Workshop</button>
                    </div>

                    <div class="field">
                        <div class="row-between">
                            <label class="field__label" for="simDistance">Jarak sekali jalan ke workshop</label>
                            <strong class="tabular" x-text="Number(simDistance).toFixed(1).replace('.', ',') + '\u00A0km'">4,2&nbsp;km</strong>
                        </div>
                        <input id="simDistance" class="liquid-range" type="range" min="0.5" max="15" step="0.1" x-model.number="simDistance" />
                        <div class="row-between">
                            <span class="muted">0,5&nbsp;km</span>
                            <span class="muted">Batas radar 15&nbsp;km</span>
                        </div>
                    </div>

                    <hr class="rule" />

                    <div class="row-between">
                        <div>
                            <div class="muted">Estimasi ongkir total (PP)</div>
                            <div class="price-hero" x-text="formatRp(simDeliveryFee)">Rp13.000</div>
                        </div>
                        <span class="status-pill status-pill--info" x-text="simMethod === 'dropoff' ? 'Drop-off Gratis' : 'Tarif PP'">Tarif PP</span>
                    </div>
                    <p class="muted" x-text="simMethod === 'dropoff' ? 'Anda mengantar dan mengambil perangkat langsung ke workshop teknisi (Ongkir Rp0).' : 'Minimal Rp8.000 untuk jarak hingga 2\u00A0km, lalu Rp3.000 per km dibulatkan ke atas kelipatan Rp500.'"></p>

                    <ul class="ledger-list">
                        <li class="ledger-row">
                            <span class="muted">Biaya layanan platform tetap</span>
                            <strong class="tabular">Rp5.000</strong>
                        </li>
                        <li class="ledger-row">
                            <span class="muted">Waktu pembayaran customer</span>
                            <strong>Setelah foto QC terunggah</strong>
                        </li>
                    </ul>

                    <button class="btn btn--glass btn--block" type="button" @click="bookMethod = simMethod; navigateTo('screen-3')">
                        Lanjut Booking dengan Metode Ini
                    </button>
                </x-glass-card>

                <x-glass-card span="8">
                    <div class="row-between">
                        <h3 class="section-title">Alur Kerja Empat Tahap</h3>
                        <button class="btn btn--glass btn--sm" type="button" @click="navigateTo('screen-7')">Lihat Contoh Tracking</button>
                    </div>
                    <ol class="step-list">
                        <li>
                            <strong>Booking dan Pin Lokasi</strong>
                            <p class="muted">Pilih kerusakan HP atau laptop, unggah foto kondisi, lalu geser pin Leaflet.js untuk lokasi.</p>
                        </li>
                        <li>
                            <strong>Radar Teknisi Terverifikasi</strong>
                            <p class="muted">Sistem menyaring mitra online terdekat dengan slot aktif kurang dari dua order.</p>
                        </li>
                        <li>
                            <strong>Approval Gate dan Foto QC</strong>
                            <p class="muted">Teknisi mengirim rincian biaya jasa dan suku cadang. Perbaikan baru dimulai setelah disetujui.</p>
                        </li>
                        <li>
                            <strong>Midtrans dan Garansi Resmi</strong>
                            <p class="muted">Bayar setelah foto hasil QC diverifikasi. E-receipt serta sertifikat garansi aktif otomatis.</p>
                        </li>
                    </ol>
                </x-glass-card>

                <x-glass-card variant="sapphire" span="4">
                    <h3 class="tile-title">Perlindungan Konsumen Tanpa Biaya Tersembunyi</h3>
                    <p class="muted">Seluruh kalkulasi uang dilakukan dalam bilangan bulat Rupiah di Laravel 13 agar nominal tagihan selalu sinkron.</p>
                    <dl class="dl-grid">
                        <div>
                            <dt>Timeout respons</dt>
                            <dd class="tabular">10 menit</dd>
                        </div>
                        <div>
                            <dt>Verifikasi bayar</dt>
                            <dd>Webhook SHA-512</dd>
                        </div>
                        <div>
                            <dt>Dokumen mitra</dt>
                            <dd>S3 Private Bucket</dd>
                        </div>
                        <div>
                            <dt>Privasi data</dt>
                            <dd>Patuh UU PDP</dd>
                        </div>
                    </dl>
                </x-glass-card>
            </div>
        </section>

        <!-- ================================================================
             LAYAR 2: AUTENTIKASI MULTI-ROLE & CONSENT UU PDP
             ================================================================ -->
        <section id="screen-2" x-show="activeScreen === 'screen-2'" x-cloak aria-labelledby="s2-heading">
            <div class="bento-grid">
                <x-glass-card span="7">
                    <div>
                        <h2 id="s2-heading" class="section-title">Masuk atau Buat Akun</h2>
                        <p class="muted">Pilih peran Customer atau Mitra Teknisi. Akun Admin hanya dibuat oleh seeder internal.</p>
                    </div>

                    <div class="segmented segmented--full" role="tablist" aria-label="Mode autentikasi">
                        <button type="button" class="segmented__btn" :class="{ 'is-active': authMode === 'register' }" @click="authMode = 'register'">Daftar Baru</button>
                        <button type="button" class="segmented__btn" :class="{ 'is-active': authMode === 'login' }" @click="authMode = 'login'">Masuk Akun</button>
                    </div>

                    <div class="field">
                        <span class="field__label">Peran akun (whitelist publik)</span>
                        <div class="segmented segmented--full" role="group" aria-label="Pilih peran akun">
                            <button type="button" class="segmented__btn" :class="{ 'is-active': authRole === 'customer' }" @click="authRole = 'customer'">Customer</button>
                            <button type="button" class="segmented__btn" :class="{ 'is-active': authRole === 'teknisi' }" @click="authRole = 'teknisi'">Mitra Teknisi</button>
                        </div>
                    </div>

                    <div x-show="authRole === 'customer'" class="stack-sm">
                        <button type="button" class="btn btn--glass btn--block" @click="navigateTo('screen-3')">
                            Lanjutkan dengan Google (Khusus Customer)
                        </button>
                        <hr class="rule" />
                    </div>

                    <div x-show="authRole === 'teknisi'">
                        <strong>Pendaftaran khusus formulir reguler</strong>
                        <p class="muted">Login Google dinonaktifkan untuk Mitra Teknisi karena akun bengkel wajib mengunggah dokumen verifikasi workshop.</p>
                        <hr class="rule" />
                    </div>

                    <form @submit.prevent="submitAuthForm()" class="stack-md">
                        <div class="field" x-show="authMode === 'register'">
                            <label class="field__label" for="authName">Nama lengkap</label>
                            <input id="authName" name="name" class="input" type="text" autocomplete="name" value="Nadia Kusuma" />
                        </div>

                        <div class="bento-sub-2">
                            <div class="field">
                                <label class="field__label" for="authEmail">Alamat email</label>
                                <input id="authEmail" name="email" class="input" type="email" autocomplete="email" value="nadia.kusuma@example.com" />
                            </div>
                            <div class="field">
                                <label class="field__label" for="authPhone">Nomor WhatsApp</label>
                                <input id="authPhone" name="phone" class="input" type="tel" autocomplete="tel" value="0812-8841-2209" />
                            </div>
                        </div>

                        <div class="field">
                            <label class="field__label" for="authPass">Kata sandi</label>
                            <input id="authPass" name="password" class="input" type="password" autocomplete="current-password" value="KataSandiAman2026" />
                        </div>

                        <div x-show="authMode === 'register' && authRole === 'teknisi'" class="stack-md">
                            <hr class="rule" />
                            <div class="bento-sub-2">
                                <div class="field">
                                    <label class="field__label" for="workshopName">Nama workshop</label>
                                    <input id="workshopName" class="input" type="text" value="Sinar Tech Repair Lab" />
                                </div>
                                <div class="field">
                                    <label class="field__label" for="workshopAddress">Alamat workshop</label>
                                    <input id="workshopAddress" class="input" type="text" value="Jl. Dipatiukur No. 48, Bandung" />
                                </div>
                            </div>

                            <div class="field">
                                <span class="field__label">Dokumen verifikasi privat (S3 Private Bucket)</span>
                                <div class="bento-sub-3">
                                    <button type="button" class="upload-zone" @click="uploadedDocs.ktp = true">
                                        <div>
                                            <div class="upload-zone__title">Foto KTP</div>
                                            <span class="muted" x-text="uploadedDocs.ktp ? 'Terunggah' : 'Klik unggah'">Klik unggah</span>
                                        </div>
                                    </button>
                                    <button type="button" class="upload-zone" @click="uploadedDocs.cert = true">
                                        <div>
                                            <div class="upload-zone__title">Sertifikat</div>
                                            <span class="muted" x-text="uploadedDocs.cert ? 'Terunggah' : 'Klik unggah'">Klik unggah</span>
                                        </div>
                                    </button>
                                    <button type="button" class="upload-zone" @click="uploadedDocs.workshop = true">
                                        <div>
                                            <div class="upload-zone__title">Workshop</div>
                                            <span class="muted" x-text="uploadedDocs.workshop ? 'Terunggah' : 'Klik unggah'">Klik unggah</span>
                                        </div>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <label x-show="authMode === 'register'" class="row-wrap" style="align-items: flex-start; cursor: pointer;">
                            <input type="checkbox" x-model="pdpConsent" style="margin-top: 4px; width: 18px; height: 18px; flex-shrink: 0;" />
                            <span class="muted" style="flex: 1;">
                                Saya menyetujui pemrosesan data pribadi sesuai <strong>Kebijakan Privasi dan UU PDP</strong>. Waktu persetujuan dicatat pada kolom <code>pdp_consent_at</code>.
                            </span>
                        </label>

                        <button type="submit" class="btn btn--primary btn--block" x-text="authMode === 'login' ? (authRole === 'teknisi' ? 'Masuk ke Dashboard Teknisi' : 'Masuk sebagai Customer') : (authRole === 'teknisi' ? 'Ajukan Pendaftaran Mitra Teknisi' : 'Buat Akun Customer')"></button>
                    </form>
                </x-glass-card>

                <x-glass-card variant="tinted" span="5">
                    <h3 class="tile-title">Kebijakan Akses dan Privasi</h3>
                    <p class="muted">Kontrol akses berbasis peran (Spatie RBAC) memisahkan hak akses Customer, Teknisi, dan Admin secara ketat.</p>
                    <ul class="ledger-list">
                        <li class="ledger-row" style="flex-direction: column; align-items: flex-start;">
                            <strong>Verifikasi email Google</strong>
                            <span class="muted">Penautan OAuth hanya menerima email Google terverifikasi dan khusus akun Customer.</span>
                        </li>
                        <li class="ledger-row" style="flex-direction: column; align-items: flex-start;">
                            <strong>Hak penghapusan dan anonimisasi</strong>
                            <span class="muted">Data identitas dapat dianonimisasi kapan saja tanpa merusak integritas catatan finansial.</span>
                        </li>
                        <li class="ledger-row" style="flex-direction: column; align-items: flex-start;">
                            <strong>Streaming berkas terotorisasi</strong>
                            <span class="muted">Dokumen KTP, sertifikat, dan foto perangkat disajikan lewat controller berotorisasi Policy.</span>
                        </li>
                    </ul>
                </x-glass-card>
            </div>
        </section>

        <!-- ================================================================
             LAYAR 3: FORM BOOKING & REAL LEAFLET.JS MAP (NOMINATIM OSM)
             ================================================================ -->
        <section id="screen-3" x-show="activeScreen === 'screen-3'" x-cloak aria-labelledby="s3-heading">
            <div class="bento-grid">
                <x-glass-card span="7">
                    <div>
                        <h2 id="s3-heading" class="section-title">Form Booking Servis</h2>
                        <p class="muted">Isi informasi perangkat dan kerusakan agar kandidat teknisi menyiapkan peralatan yang sesuai.</p>
                    </div>

                    <div class="field">
                        <span class="field__label">Kategori perangkat</span>
                        <div class="segmented segmented--full" role="group" aria-label="Pilih kategori perangkat">
                            <button type="button" class="segmented__btn" :class="{ 'is-active': deviceType === 'HP' }" @click="switchDeviceType('HP')">Smartphone (HP)</button>
                            <button type="button" class="segmented__btn" :class="{ 'is-active': deviceType === 'Laptop' }" @click="switchDeviceType('Laptop')">Laptop</button>
                        </div>
                    </div>

                    <div class="bento-sub-2">
                        <div class="field">
                            <label class="field__label" for="damageCategory">Jenis kerusakan</label>
                            <select id="damageCategory" class="select" x-model="selectedCategoryId">
                                <template x-for="cat in activeCategories" :key="cat.id">
                                    <option :value="cat.id" x-text="cat.name"></option>
                                </template>
                            </select>
                        </div>
                        <div class="field">
                            <label class="field__label" for="deviceModel">Merek dan model perangkat</label>
                            <input id="deviceModel" class="input" type="text" x-model="deviceModel" />
                        </div>
                    </div>

                    <div class="field">
                        <label class="field__label" for="complaintDesc">Deskripsi keluhan</label>
                        <textarea id="complaintDesc" class="textarea" x-model="complaintDesc"></textarea>
                    </div>

                    <div class="field">
                        <span class="field__label">Foto kondisi kerusakan (maksimal 1 foto privat)</span>
                        <button type="button" class="upload-zone" @click="problemPhotoName = deviceType === 'HP' ? 'foto_kerusakan_hp.jpg' : 'foto_kerusakan_laptop.jpg'">
                            <span class="upload-zone__title">Unggah atau Ganti Foto Kerusakan</span>
                        </button>
                        <span class="muted">Terlampir: <code x-text="problemPhotoName"></code></span>
                    </div>

                    <hr class="rule" />

                    <div class="row-between">
                        <div>
                            <span class="muted">Estimasi harga dasar kategori</span>
                            <div class="kpi-value" x-text="formatRp(selectedCategoryBase)">Rp1.250.000</div>
                        </div>
                        <p class="muted" style="max-width: 30ch;">Nominal final baru berlaku setelah diagnosis disetujui pada Approval Gate.</p>
                    </div>
                </x-glass-card>

                <x-glass-card variant="tinted" span="5">
                    <div>
                        <h3 class="tile-title">Peta Interaktif Leaflet.js</h3>
                        <p class="muted">Klik peta atau geser pin untuk memicu reverse geocoding Nominatim OSM secara otomatis.</p>
                    </div>

                    <div id="ezcellLeafletMap" class="interactive-map" aria-label="Peta interaktif OpenStreetMap Leaflet"></div>

                    <div>
                        <strong x-text="geocodingBusy ? 'Mencari alamat via Nominatim OSM...' : pickupAddress"></strong>
                        <div class="muted"><code x-text="`${pickupLat}, ${pickupLng}`"></code> (OpenStreetMap Nominatim)</div>
                    </div>

                    <div class="field">
                        <span class="field__label">Metode penyerahan perangkat</span>
                        <div class="segmented segmented--full" role="group" aria-label="Metode penyerahan">
                            <button type="button" class="segmented__btn" :class="{ 'is-active': bookMethod === 'pickup' }" @click="bookMethod = 'pickup'">Pickup &amp; Delivery</button>
                            <button type="button" class="segmented__btn" :class="{ 'is-active': bookMethod === 'dropoff' }" @click="bookMethod = 'dropoff'">Drop-off (Rp0)</button>
                        </div>
                    </div>

                    <ul class="ledger-list">
                        <li class="ledger-row">
                            <span class="muted">Jarak Haversine teknisi terdekat</span>
                            <strong class="tabular" x-text="nearestDistanceKm.toFixed(1).replace('.', ',') + '\u00A0km'"></strong>
                        </li>
                        <li class="ledger-row">
                            <span class="muted">Estimasi ongkir (K3)</span>
                            <strong class="tabular" x-text="formatRp(bookEstimatedOngkir)"></strong>
                        </li>
                        <li class="ledger-row">
                            <span class="muted">Biaya layanan platform</span>
                            <strong class="tabular">Rp5.000</strong>
                        </li>
                    </ul>

                    <button type="button" class="btn btn--primary btn--block" @click="navigateTo('screen-4')">
                        Cari Teknisi Terdekat
                    </button>
                </x-glass-card>
            </div>
        </section>

        <!-- ================================================================
             LAYAR 4: RADAR MATCHING & KANDIDAT TEKNISI
             ================================================================ -->
        <section id="screen-4" x-show="activeScreen === 'screen-4'" x-cloak aria-labelledby="s4-heading">
            <div class="bento-grid">
                <x-glass-card variant="tinted" span="5">
                    <div class="row-between">
                        <h2 id="s4-heading" class="tile-title">Radar Pencarian Haversine</h2>
                        <button type="button" class="btn btn--glass btn--sm" @click="radarPaused = !radarPaused" x-text="radarPaused ? 'Jalankan Radar' : 'Jeda Radar'"></button>
                    </div>

                    <div class="radar-canvas" :class="{ 'is-paused': radarPaused }" aria-label="Visualisasi radar kandidat teknisi terdekat">
                        <div class="radar-ring radar-ring--1"></div>
                        <div class="radar-ring radar-ring--2"></div>
                        <div class="radar-ring radar-ring--3"></div>
                        <div class="radar-sweep" aria-hidden="true"></div>
                        <div class="radar-center" title="Lokasi Anda"></div>
                        <template x-for="tech in filteredTechnicians" :key="tech.id">
                            <button
                                type="button"
                                class="radar-blip"
                                :class="{ 'is-selected': selectedTechId === tech.id }"
                                :style="`left: ${tech.x}%; top: ${tech.y}%;`"
                                @click="selectedTechId = tech.id"
                                x-text="tech.distance.toFixed(1).replace('.', ',') + '\u00A0km'"
                            ></button>
                        </template>
                    </div>

                    <ul class="ledger-list">
                        <li class="ledger-row">
                            <span class="muted">Perangkat dipesan</span>
                            <strong x-text="deviceModel"></strong>
                        </li>
                        <li class="ledger-row">
                            <span class="muted">Metode antar</span>
                            <strong x-text="bookMethod === 'dropoff' ? 'Drop-off (Rp0)' : 'Pickup & Delivery'"></strong>
                        </li>
                        <li class="ledger-row">
                            <span class="muted">Batas respons teknisi (K5)</span>
                            <strong class="tabular">10 menit</strong>
                        </li>
                    </ul>
                </x-glass-card>

                <x-glass-card span="7">
                    <div class="row-between">
                        <div>
                            <h3 class="section-title">Kandidat Teknisi Terdekat</h3>
                            <p class="muted" x-text="`${filteredTechnicians.filter(t => t.activeOrders < 2).length} kandidat terverifikasi tersedia dalam radius 15\u00A0km.`"></p>
                        </div>
                        <div class="liquid-switch" :class="{ 'is-on': onlyAvailableSlots }" role="switch" :aria-checked="String(onlyAvailableSlots)" tabindex="0" @click="onlyAvailableSlots = !onlyAvailableSlots" @keydown.enter.prevent="onlyAvailableSlots = !onlyAvailableSlots">
                            <span class="liquid-switch__track"><span class="liquid-switch__thumb"></span></span>
                            <span class="field__label">Hanya slot tersedia</span>
                        </div>
                    </div>

                    <div>
                        <template x-for="tech in filteredTechnicians" :key="tech.id">
                            <div class="tech-row" :class="{ 'is-selected': selectedTechId === tech.id, 'is-disabled': tech.activeOrders >= 2 }">
                                <div class="row-between">
                                    <div>
                                        <strong x-text="tech.workshop"></strong>
                                        <div class="muted" x-text="`Mitra ${tech.owner}, rating ${tech.rating} (${tech.reviews} ulasan)`"></div>
                                    </div>
                                    <span
                                        class="x-capacity-badge"
                                        :class="tech.activeOrders >= 2 ? 'x-capacity-badge--full' : (tech.activeOrders === 1 ? 'x-capacity-badge--half' : 'x-capacity-badge--open')"
                                        x-text="`Slot ${tech.activeOrders}/2`"
                                    ></span>
                                </div>
                                <div class="row-between">
                                    <span class="muted">
                                        Jarak <strong class="tabular" x-text="tech.distance.toFixed(1).replace('.', ',') + '\u00A0km'"></strong>,
                                        ongkir <strong class="tabular" x-text="formatRp(calcDeliveryFeeK3(tech.distance, bookMethod))"></strong>
                                    </span>
                                    <button type="button" class="btn btn--primary btn--sm" :disabled="tech.activeOrders >= 2" @click="chooseTechnician(tech)" x-text="tech.activeOrders >= 2 ? 'Kuota Penuh' : 'Pilih Teknisi'"></button>
                                </div>
                            </div>
                        </template>
                    </div>
                </x-glass-card>
            </div>
        </section>

        <!-- ================================================================
             LAYAR 5: DASHBOARD TEKNISI, TOGGLE ONLINE & ORDER MASUK
             ================================================================ -->
        <section id="screen-5" x-show="activeScreen === 'screen-5'" x-cloak aria-labelledby="s5-heading">
            <div class="bento-grid">
                <x-glass-card variant="tinted" span="7">
                    <div class="row-between">
                        <div>
                            <h2 id="s5-heading" class="section-title">Sinar Tech Repair Lab</h2>
                            <p class="muted">Jl. Dipatiukur No. 48, Coblong, Bandung</p>
                        </div>
                        <span class="status-pill status-pill--success">Workshop Terverifikasi</span>
                    </div>

                    <hr class="rule" />

                    <div class="row-between">
                        <div>
                            <strong>Status penerimaan order</strong>
                            <p class="muted" x-text="techOnline ? 'Aktif tampil di radar customer terdekat.' : 'Disembunyikan sementara dari radar pencarian.'"></p>
                        </div>
                        <div class="liquid-switch" :class="{ 'is-on': techOnline }" role="switch" :aria-checked="String(techOnline)" tabindex="0" @click="techOnline = !techOnline" @keydown.enter.prevent="techOnline = !techOnline">
                            <span class="liquid-switch__track"><span class="liquid-switch__thumb"></span></span>
                            <strong x-text="techOnline ? 'Online' : 'Offline'"></strong>
                        </div>
                    </div>
                </x-glass-card>

                <x-glass-card span="5">
                    <div class="row-between">
                        <h3 class="tile-title">Kuota Order Aktif</h3>
                        <span class="x-capacity-badge" :class="techActiveSlots >= 2 ? 'x-capacity-badge--full' : (techActiveSlots === 1 ? 'x-capacity-badge--half' : 'x-capacity-badge--open')" x-text="`Slot ${techActiveSlots}/2`"></span>
                    </div>
                    <p class="muted">Dibatasi ketat maksimal dua order aktif dengan <code>lockForUpdate</code> dan batas basis data 0 hingga 2.</p>

                    <div class="slot-bars">
                        <div class="slot-bar" :class="techActiveSlots >= 1 ? (techActiveSlots >= 2 ? 'is-full' : 'is-filled') : ''"></div>
                        <div class="slot-bar" :class="techActiveSlots >= 2 ? 'is-full' : ''"></div>
                    </div>

                    <div class="row-between">
                        <span class="muted" x-text="techActiveSlots >= 2 ? 'Kuota penuh (2/2). Order baru dikunci.' : `Tersisa ${2 - techActiveSlots} slot order baru.`"></span>
                        <button type="button" class="btn btn--glass btn--sm" @click="resetSlotDemo()">Reset Demo Slot</button>
                    </div>
                </x-glass-card>

                <x-glass-card span="5">
                    <div class="row-between">
                        <h3 class="tile-title">Order Masuk</h3>
                        <span class="timer-pill" x-text="countdownFormatted">09:45</span>
                    </div>

                    <div x-show="hasIncomingOrder" class="stack-sm">
                        <div class="row-between">
                            <code class="code-id">ORD-20261212-004</code>
                            <span class="status-pill status-pill--info">Pickup, 2,4&nbsp;km</span>
                        </div>
                        <strong>iPhone 13 Pro 256GB (Ganti LCD Original)</strong>
                        <p class="muted">Customer: Nadia Kusuma, Jl. Ir. H. Juanda No. 112. Estimasi ongkir PP Rp8.000.</p>
                        <div class="row-wrap">
                            <button type="button" class="btn btn--primary btn--sm" :disabled="techActiveSlots >= 2 || !techOnline" @click="acceptIncomingOrder()">Terima Order</button>
                            <button type="button" class="btn btn--danger-soft btn--sm" @click="hasIncomingOrder = false">Tolak</button>
                        </div>
                    </div>

                    <p x-show="!hasIncomingOrder" class="muted">Belum ada order baru menunggu respons.</p>
                </x-glass-card>

                <x-glass-card span="7">
                    <div class="row-between">
                        <h3 class="tile-title">Order Aktif Dikerjakan</h3>
                        <span class="muted">Buka form diagnosis atau unggah bukti QC</span>
                    </div>
                    <div class="ledger-list">
                        <template x-for="order in techOrders" :key="order.code">
                            <div class="ledger-row">
                                <div>
                                    <code x-text="order.code"></code>
                                    <div><strong x-text="order.device"></strong></div>
                                    <span class="muted" x-text="`${order.customer} (${order.status})`"></span>
                                </div>
                                <button type="button" class="btn btn--glass btn--sm" @click="navigateTo('screen-6')">Buka Diagnosis</button>
                            </div>
                        </template>
                    </div>
                </x-glass-card>
            </div>
        </section>

        <!-- ================================================================
             LAYAR 6: FORM DIAGNOSIS, KALKULASI K1 & UPLOAD QC
             ================================================================ -->
        <section id="screen-6" x-show="activeScreen === 'screen-6'" x-cloak aria-labelledby="s6-heading">
            <div class="bento-grid">
                <x-glass-card span="7">
                    <div class="row-between">
                        <div>
                            <h2 id="s6-heading" class="section-title">Diagnosis dan Rincian Biaya</h2>
                            <p class="muted">Order <code x-text="orderCode"></code> untuk <span x-text="deviceModel"></span> (Nadia Kusuma)</p>
                        </div>
                        <span class="status-pill" :class="orderState === 'DIBATALKAN' ? 'status-pill--danger' : (isApprovedOrBeyond ? 'status-pill--success' : 'status-pill--warning')" x-text="orderState === 'DIBATALKAN' ? 'Ditolak customer' : (isApprovedOrBeyond ? 'Disetujui customer' : 'Menunggu persetujuan')"></span>
                    </div>

                    <div class="field">
                        <label class="field__label" for="diagNote">Catatan hasil pengecekan teknis</label>
                        <textarea id="diagNote" class="textarea" x-model="diagNote"></textarea>
                    </div>

                    <div class="bento-sub-2">
                        <div class="field">
                            <label class="field__label" for="inputServiceFee">Biaya jasa teknisi (Rp)</label>
                            <input id="inputServiceFee" class="input tabular" type="number" min="0" step="5000" x-model.number="serviceFee" />
                        </div>
                        <div class="field">
                            <label class="field__label" for="inputSparepartFee">Biaya suku cadang (Rp)</label>
                            <input id="inputSparepartFee" class="input tabular" type="number" min="0" step="5000" x-model.number="sparepartFee" />
                        </div>
                    </div>

                    <hr class="rule" />

                    <ul class="ledger-list">
                        <li class="ledger-row"><span class="muted">Subtotal jasa dan suku cadang</span><strong class="tabular" x-text="formatRp(k1.subtotal)"></strong></li>
                        <li class="ledger-row"><span class="muted">Ongkos kirim pulang pergi</span><strong class="tabular" x-text="formatRp(k1.deliveryFee)"></strong></li>
                        <li class="ledger-row"><span class="muted">Biaya layanan platform tetap</span><strong class="tabular">Rp5.000</strong></li>
                        <li class="ledger-row ledger-row--total"><span>Total tagihan customer</span><span class="tabular" x-text="formatRp(k1.totalAmount)"></span></li>
                        <li class="ledger-row"><span class="muted">Komisi platform: floor(10% kali jasa) tambah Rp5.000</span><strong class="tabular" x-text="formatRp(k1.platformFee)"></strong></li>
                        <li class="ledger-row"><strong>Pendapatan bersih teknisi</strong><strong class="tabular" style="color: var(--status-success);" x-text="formatRp(k1.technicianEarning)"></strong></li>
                    </ul>

                    <button type="button" class="btn btn--primary btn--block" @click="sendEstimationToCustomer()">
                        Ajukan ke Approval Gate Customer
                    </button>
                </x-glass-card>

                <x-glass-card variant="sapphire" span="5">
                    <div>
                        <h3 class="tile-title">Progres Perbaikan dan Bukti QC</h3>
                        <p class="muted">Perbaikan dilarang dimulai sebelum estimasi disetujui oleh customer.</p>
                    </div>

                    <div x-show="!isApprovedOrBeyond" class="stack-md">
                        <span class="status-pill status-pill--on-dark">Terkunci oleh Approval Gate</span>
                        <p class="muted">Sistem memeriksa <code>approval_status = approved</code> sebelum mengaktifkan unggahan foto Quality Control.</p>
                        <button type="button" class="btn btn--glass btn--block" @click="navigateTo('screen-7')">Buka Layar 7 untuk Persetujuan</button>
                    </div>

                    <div x-show="isApprovedOrBeyond" class="stack-md">
                        <div class="row-between">
                            <span class="status-pill status-pill--on-dark">Quality Control</span>
                            <code x-text="qcUploaded ? 'qc_iphone13pro_ok.jpg' : 'Belum diunggah'"></code>
                        </div>
                        <div>
                            <strong x-text="qcUploaded ? 'Foto QC Terunggah (Siap Dibayar)' : 'Unggah Foto Hasil Perbaikan'"></strong>
                            <p class="muted">Syarat wajib sebelum tombol “Bayar Sekarang” aktif pada layar pelanggan.</p>
                        </div>
                        <button type="button" class="btn btn--glass btn--block" @click="uploadQcProof()">Unggah Foto Bukti QC</button>
                        <button type="button" class="btn btn--glass btn--block" :disabled="!paymentSettled || deviceReturned" @click="confirmDeviceReturned()" x-text="deviceReturned ? 'Perangkat Kembali dan Slot Dilepas (1x)' : 'Konfirmasi Perangkat Dikembalikan'"></button>
                    </div>
                </x-glass-card>
            </div>
        </section>

        <!-- ================================================================
             LAYAR 7: TRACKING 6 STATUS, APPROVAL GATE & MIDTRANS SNAP
             ================================================================ -->
        <section id="screen-7" x-show="activeScreen === 'screen-7'" x-cloak aria-labelledby="s7-heading">
            <div class="bento-grid">
                <x-glass-card span="12">
                    <div class="row-between">
                        <div>
                            <h2 id="s7-heading" class="section-title">Pelacakan Pesanan</h2>
                            <p class="muted">Kode <code x-text="orderCode"></code> ditangani oleh <strong x-text="assignedTechName"></strong></p>
                        </div>
                        <span class="status-pill" :class="orderState === 'DIBATALKAN' ? 'status-pill--danger' : (orderState === 'BERGARANSI' ? 'status-pill--success' : (orderState === 'DIPROSES_B' ? 'status-pill--info' : 'status-pill--warning'))" x-text="orderState === 'DIBATALKAN' ? 'Dibatalkan' : (orderState === 'BERGARANSI' ? 'Bergaransi (Aktif)' : (orderState === 'DIPROSES_B' ? 'Diproses (QC siap bayar)' : 'Diproses (Approval Gate)'))"></span>
                    </div>

                    <x-status-stepper :alpine-bind="true" />

                    <div class="row-wrap">
                        <span class="muted">Pratinjau cepat status:</span>
                        <button type="button" class="btn btn--glass btn--sm" @click="orderState = 'DIPROSES_A'; qcUploaded = false; paymentSettled = false">Tahap A (Approval)</button>
                        <button type="button" class="btn btn--glass btn--sm" @click="orderState = 'DIPROSES_B'; qcUploaded = true; paymentSettled = false">Tahap B (Siap Bayar)</button>
                        <button type="button" class="btn btn--glass btn--sm" @click="orderState = 'BERGARANSI'; qcUploaded = true; paymentSettled = true">Bergaransi</button>
                        <button type="button" class="btn btn--danger-soft btn--sm" @click="orderState = 'DIBATALKAN'; qcUploaded = false; paymentSettled = false">Dibatalkan</button>
                    </div>
                </x-glass-card>

                <x-glass-card variant="tinted" span="7">
                    <div class="row-between">
                        <h3 class="tile-title">Approval Gate: Rincian Biaya</h3>
                        <span class="status-pill" :class="orderState === 'DIBATALKAN' ? 'status-pill--danger' : (isApprovedOrBeyond ? 'status-pill--success' : 'status-pill--warning')" x-text="orderState === 'DIBATALKAN' ? 'Estimasi ditolak' : (orderState === 'BERGARANSI' ? 'Lunas dan bergaransi' : (isApprovedOrBeyond ? 'Estimasi disetujui' : 'Menunggu persetujuan'))"></span>
                    </div>

                    <div>
                        <strong>Catatan diagnosis teknisi</strong>
                        <p class="muted" x-text="diagNote"></p>
                    </div>

                    <ul class="ledger-list">
                        <li class="ledger-row"><span class="muted">Biaya jasa perbaikan</span><strong class="tabular" x-text="formatRp(k1.serviceFee)"></strong></li>
                        <li class="ledger-row"><span class="muted">Biaya suku cadang</span><strong class="tabular" x-text="formatRp(k1.sparepartFee)"></strong></li>
                        <li class="ledger-row"><span class="muted">Ongkos kirim pulang pergi</span><strong class="tabular" x-text="formatRp(k1.deliveryFee)"></strong></li>
                        <li class="ledger-row"><span class="muted">Biaya layanan platform</span><strong class="tabular">Rp5.000</strong></li>
                        <li class="ledger-row ledger-row--total"><span>Total tagihan</span><span class="tabular" x-text="formatRp(k1.totalAmount)"></span></li>
                    </ul>

                    <div x-show="orderState === 'DIPROSES_A'" class="row-wrap">
                        <button type="button" class="btn btn--primary" @click="approveEstimation()">Setujui Estimasi</button>
                        <button type="button" class="btn btn--danger-soft" @click="rejectEstimation()">Tolak Tanpa Penalti</button>
                    </div>

                    <div x-show="orderState === 'DIBATALKAN'">
                        <hr class="rule" />
                        <strong style="color: var(--status-danger);">Pesanan Dibatalkan Tanpa Penalti (K6)</strong>
                        <p class="muted">Estimasi biaya ditolak. Perangkat dijadwalkan kembali ke pelanggan, lalu slot kuota teknisi dilepas setelah pengembalian dikonfirmasi.</p>
                    </div>

                    <div x-show="orderState === 'DIPROSES_B'" class="stack-md">
                        <hr class="rule" />
                        <div class="row-between">
                            <div>
                                <strong>Bukti Foto QC Terverifikasi</strong>
                                <p class="muted">Layar OLED dan True Tone berfungsi normal (<code>qc_iphone13pro_ok.jpg</code>).</p>
                            </div>
                            <span class="status-pill status-pill--success">QC Lolos</span>
                        </div>
                        <button type="button" class="btn btn--primary btn--block" @click="openModal = 'snap'">Bayar Sekarang via Midtrans Snap</button>
                    </div>

                    <div x-show="orderState === 'BERGARANSI' || orderState === 'SELESAI'" class="row-between">
                        <div>
                            <strong style="color: var(--status-success);">Pembayaran Lunas (Webhook SHA-512)</strong>
                            <p class="muted">E-receipt dan sertifikat garansi digital Anda telah diterbitkan.</p>
                        </div>
                        <button type="button" class="btn btn--glass btn--sm" @click="navigateTo('screen-8')">Buka Sertifikat Garansi</button>
                    </div>
                </x-glass-card>

                <x-glass-card span="5">
                    <h3 class="tile-title">Riwayat Audit Status</h3>
                    <div class="ledger-list">
                        <template x-for="(log, idx) in auditLogs.slice().reverse()" :key="idx">
                            <div class="ledger-row" style="flex-direction: column; align-items: flex-start;">
                                <div class="row-between" style="width: 100%;">
                                    <strong x-text="log.status"></strong>
                                    <span class="muted tabular" x-text="log.time"></span>
                                </div>
                                <span class="muted" x-text="log.note"></span>
                                <span class="muted" x-text="`Oleh: ${log.actor}`"></span>
                            </div>
                        </template>
                    </div>
                </x-glass-card>
            </div>
        </section>

        <!-- ================================================================
             LAYAR 8: E-RECEIPT, GARANSI, ULASAN & PUSAT ADMIN
             ================================================================ -->
        <section id="screen-8" x-show="activeScreen === 'screen-8'" x-cloak aria-labelledby="s8-heading">
            <div class="stack-md">
                <div class="row-between">
                    <div>
                        <h2 id="s8-heading" class="section-title">Garansi Digital dan Pusat Admin</h2>
                        <p class="muted">Beralih antara tampilan pelanggan pasca-servis dan panel kontrol Admin.</p>
                    </div>
                    <div class="segmented" role="tablist" aria-label="Pilih sub-tampilan Layar 8">
                        <button type="button" class="segmented__btn" :class="{ 'is-active': s8Tab === 'customer-receipt' }" @click="s8Tab = 'customer-receipt'">E-Receipt &amp; Garansi</button>
                        <button type="button" class="segmented__btn" :class="{ 'is-active': s8Tab === 'admin-panel' }" @click="s8Tab = 'admin-panel'">Pusat Admin</button>
                    </div>
                </div>

                <!-- Sub-tab A -->
                <div x-show="s8Tab === 'customer-receipt'" class="bento-grid">
                    <x-glass-card variant="sapphire" span="7">
                        <div class="row-between">
                            <span class="status-pill status-pill--on-dark">Sertifikat Garansi Resmi</span>
                            <code class="code-id">WRT-EZC-2026-8841</code>
                        </div>
                        <div>
                            <h3 class="section-title">Garansi Servis 30 Hari</h3>
                            <p class="muted"><span x-text="deviceModel"></span>, penggantian modul layar OLED Grade A beserta kalibrasi sentuhan.</p>
                        </div>
                        <dl class="dl-grid">
                            <div><dt>Pemilik perangkat</dt><dd>Nadia Kusuma</dd></div>
                            <div><dt>Berlaku hingga</dt><dd>11 Januari 2027</dd></div>
                            <div><dt>Mitra workshop</dt><dd x-text="assignedTechName"></dd></div>
                            <div><dt>Status garansi</dt><dd>Aktif terverifikasi</dd></div>
                        </dl>
                    </x-glass-card>

                    <x-glass-card span="5">
                        <div class="row-between">
                            <h3 class="tile-title">E-Receipt Digital</h3>
                            <span class="status-pill status-pill--success">Lunas</span>
                        </div>
                        <ul class="ledger-list">
                            <li class="ledger-row"><span class="muted">Nomor pesanan</span><code x-text="orderCode"></code></li>
                            <li class="ledger-row"><span class="muted">Midtrans Order ID</span><code x-text="midtransOrderId"></code></li>
                            <li class="ledger-row"><span class="muted">Biaya jasa</span><strong class="tabular" x-text="formatRp(k1.serviceFee)"></strong></li>
                            <li class="ledger-row"><span class="muted">Suku cadang</span><strong class="tabular" x-text="formatRp(k1.sparepartFee)"></strong></li>
                            <li class="ledger-row"><span class="muted">Ongkos kirim (PP)</span><strong class="tabular" x-text="formatRp(k1.deliveryFee)"></strong></li>
                            <li class="ledger-row"><span class="muted">Biaya layanan</span><strong class="tabular">Rp5.000</strong></li>
                            <li class="ledger-row ledger-row--total"><span>Total dibayar</span><span class="tabular" x-text="formatRp(k1.totalAmount)"></span></li>
                        </ul>
                        <div class="row-wrap">
                            <button type="button" class="btn btn--glass btn--sm" @click="openModal = 'complaint'">Ajukan Komplain</button>
                            <button type="button" class="btn btn--danger-soft btn--sm" @click="openModal = 'pdp-delete'">Anonimisasi Akun</button>
                        </div>
                    </x-glass-card>

                    <x-glass-card span="12">
                        <div class="row-between">
                            <h3 class="tile-title">Rating dan Ulasan Pelanggan</h3>
                            <strong x-text="ratingLabel"></strong>
                        </div>
                        <div class="star-row" role="radiogroup" aria-label="Pilih rating bintang">
                            <template x-for="n in [1,2,3,4,5]" :key="n">
                                <button type="button" class="star-btn" :class="{ 'is-lit': n <= rating }" :aria-label="`${n} bintang`" @click="rating = n">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                </button>
                            </template>
                        </div>
                        <div class="field">
                            <label class="field__label" for="reviewTextarea">Ulasan Anda</label>
                            <textarea id="reviewTextarea" class="textarea" x-model="reviewText"></textarea>
                        </div>
                        <div>
                            <button type="button" class="btn btn--primary" @click="pushToast(`Rating ${rating} dari 5 dicatat pada pratinjau ulasan lokal.`)">Kirim Ulasan</button>
                        </div>
                    </x-glass-card>
                </div>

                <!-- Sub-tab B: Admin -->
                <div x-show="s8Tab === 'admin-panel'" class="bento-grid">
                    <x-glass-card span="3"><span class="muted">Total order (sampel)</span><div class="kpi-value">148</div><span class="muted">Nol pelanggaran kuota</span></x-glass-card>
                    <x-glass-card span="3"><span class="muted">Nilai transaksi kotor</span><div class="kpi-value">Rp112.450.000</div><span class="muted">Integer Rupiah server</span></x-glass-card>
                    <x-glass-card span="3"><span class="muted">Komisi platform (K1)</span><div class="kpi-value">Rp4.865.000</div><span class="muted">10% jasa tambah Rp5.000</span></x-glass-card>
                    <x-glass-card span="3"><span class="muted">Antrean verifikasi mitra</span><div class="kpi-value" x-text="pendingTechs.length"></div><span class="muted">Menunggu tinjauan KTP</span></x-glass-card>

                    <x-glass-card span="5">
                        <h3 class="tile-title">Verifikasi Dokumen Mitra</h3>
                        <div class="ledger-list">
                            <template x-if="pendingTechs.length === 0">
                                <span class="muted">Seluruh pengajuan dokumen mitra telah diverifikasi.</span>
                            </template>
                            <template x-for="item in pendingTechs" :key="item.id">
                                <div class="ledger-row" style="flex-direction: column; align-items: flex-start;">
                                    <div class="row-between" style="width: 100%;">
                                        <strong x-text="item.workshop"></strong>
                                        <span class="status-pill status-pill--warning">Menunggu</span>
                                    </div>
                                    <span class="muted" x-text="`Pemilik ${item.owner}. Berkas: ${item.docs}.`"></span>
                                    <div class="row-wrap">
                                        <button type="button" class="btn btn--glass btn--sm" @click="pendingTechs = pendingTechs.filter(x => x.id !== item.id)">Setujui Mitra</button>
                                        <button type="button" class="btn btn--danger-soft btn--sm" @click="pendingTechs = pendingTechs.filter(x => x.id !== item.id)">Tolak</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </x-glass-card>

                    <x-glass-card span="7">
                        <h3 class="tile-title">Monitor Kuota Aktif Teknisi</h3>
                        <div class="glass-table-wrap">
                            <table class="glass-table">
                                <thead>
                                    <tr><th>Workshop</th><th>Status</th><th>Kuota aktif</th></tr>
                                </thead>
                                <tbody>
                                    <template x-for="tech in techniciansWithDistance" :key="tech.id">
                                        <tr>
                                            <td><strong x-text="tech.workshop"></strong></td>
                                            <td><span class="status-pill" :class="tech.online ? 'status-pill--success' : 'status-pill--warning'" x-text="tech.online ? 'Online' : 'Offline'"></span></td>
                                            <td><span class="x-capacity-badge" :class="tech.activeOrders >= 2 ? 'x-capacity-badge--full' : (tech.activeOrders === 1 ? 'x-capacity-badge--half' : 'x-capacity-badge--open')" x-text="`${tech.activeOrders}/2`"></span></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </x-glass-card>

                    <x-glass-card span="12">
                        <h3 class="tile-title">Pusat Komplain dan Sengketa</h3>
                        <div class="glass-table-wrap">
                            <table class="glass-table">
                                <thead>
                                    <tr><th>Kode order</th><th>Pelapor</th><th>Kendala</th><th>Status</th><th>Aksi</th></tr>
                                </thead>
                                <tbody>
                                    <template x-for="comp in complaints" :key="comp.id">
                                        <tr>
                                            <td><code x-text="comp.orderCode"></code></td>
                                            <td x-text="comp.reporter"></td>
                                            <td x-text="comp.description"></td>
                                            <td><span class="status-pill" :class="comp.status === 'resolved' ? 'status-pill--success' : 'status-pill--warning'" x-text="comp.status === 'resolved' ? 'Selesai' : 'Terbuka'"></span></td>
                                            <td>
                                                <template x-if="comp.status === 'resolved'"><span class="muted">Tertangani</span></template>
                                                <template x-if="comp.status !== 'resolved'">
                                                    <button type="button" class="btn btn--glass btn--sm" @click="comp.status = 'resolved'">Selesaikan</button>
                                                </template>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </x-glass-card>
                </div>
            </div>
        </section>

        <!-- Mobile Bottom Dock -->
        <nav class="mobile-dock" aria-label="Navigasi cepat mobile">
            <button type="button" class="mobile-dock__btn" :class="{ 'is-active': activeScreen === 'screen-1' }" @click="navigateTo('screen-1')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
                </svg>
                <span>Beranda</span>
            </button>
            <button type="button" class="mobile-dock__btn" :class="{ 'is-active': activeScreen === 'screen-3' }" @click="navigateTo('screen-3')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 8v8M8 12h8" />
                </svg>
                <span>Booking</span>
            </button>
            <button type="button" class="mobile-dock__btn" :class="{ 'is-active': activeScreen === 'screen-4' }" @click="navigateTo('screen-4')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" />
                    <circle cx="12" cy="12" r="4" />
                </svg>
                <span>Radar</span>
            </button>
            <button type="button" class="mobile-dock__btn" :class="{ 'is-active': activeScreen === 'screen-7' }" @click="navigateTo('screen-7')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12" />
                </svg>
                <span>Tracking</span>
            </button>
            <button type="button" class="mobile-dock__btn" :class="{ 'is-active': activeScreen === 'screen-8' }" @click="navigateTo('screen-8')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                </svg>
                <span>Garansi</span>
            </button>
        </nav>
    </main>

    {{-- Reusable Modal Component Instances --}}
    <x-modal name="snap" title="Midtrans Snap Checkout">
        <span class="muted">ID pembayaran: <code x-text="midtransOrderId"></code></span>
        <hr class="rule" />
        <div class="row-between">
            <span class="muted">Total pembayaran</span>
            <strong class="kpi-value" x-text="formatRp(k1.totalAmount)"></strong>
        </div>
        <div class="stack-sm">
            <button type="button" class="btn btn--primary btn--block" @click="simulateSnapSuccess()">Konfirmasi Bayar (Simulasi Webhook SHA-512)</button>
            <button type="button" class="btn btn--glass btn--block" @click="midtransRetryCount += 1">Simulasi Token Kedaluwarsa (Suffix K7)</button>
        </div>
    </x-modal>

    <x-modal name="complaint" title="Ajukan Komplain atau Klaim Garansi">
        <div class="field">
            <label class="field__label" for="bladeComplaintText">Detail kendala perangkat</label>
            <textarea id="bladeComplaintText" class="textarea" x-model="complaintDraft" placeholder="Jelaskan kendala setelah perbaikan..."></textarea>
        </div>
        <button type="button" class="btn btn--primary btn--block" @click="submitComplaint()">Kirim ke Pusat Komplain</button>
    </x-modal>

    <x-modal name="pdp-delete" title="Hapus dan Anonimisasi Akun">
        <p class="muted">Sesuai UU PDP, identitas akun dianonimisasi pada kolom <code>anonymized_at</code> dan <code>deleted_at</code> tanpa merusak catatan keuangan historis.</p>
        <div class="stack-sm">
            <button type="button" class="btn btn--danger-soft btn--block" @click="openModal = null; pushToast('Pratinjau UU PDP: identitas pengguna dianonimisasi, catatan finansial tetap utuh.')">Konfirmasi Anonimisasi Data</button>
            <button type="button" class="btn btn--glass btn--block" @click="openModal = null">Batal</button>
        </div>
    </x-modal>
</x-layouts.app>
