/* EzCell Liquid Glass Bento Grid Interactive Mockup Engine
 * Implements PRD v2.0 business formulas (K1-K10) and cross-screen state.
 */

(() => {
  'use strict';

  const PLATFORM_SERVICE_FEE = 5000;

  /** K3: Delivery fee (round-trip) in integer Rupiah */
  function calculateDeliveryFee(distanceKm, method) {
    if (method === 'dropoff') return 0;
    const rawFee = Math.max(8000, Math.round(distanceKm * 3000));
    return Math.ceil(rawFee / 500) * 500;
  }

  /** K1: Total bill and revenue split (exact integer Rupiah) */
  function calculateOrderSplit(serviceFee, sparepartFee, deliveryFee) {
    const s = Math.max(0, Math.round(Number(serviceFee) || 0));
    const p = Math.max(0, Math.round(Number(sparepartFee) || 0));
    const d = Math.max(0, Math.round(Number(deliveryFee) || 0));
    const totalAmount = s + p + d + PLATFORM_SERVICE_FEE;
    const platformFee = Math.floor(0.1 * s) + PLATFORM_SERVICE_FEE;
    const technicianEarning = totalAmount - platformFee;
    return {
      serviceFee: s,
      sparepartFee: p,
      deliveryFee: d,
      platformServiceFee: PLATFORM_SERVICE_FEE,
      totalAmount,
      platformFee,
      technicianEarning,
    };
  }

  function formatRp(amount) {
    return 'Rp' + Math.round(amount).toLocaleString('id-ID');
  }

  const SCREEN_META = {
    'screen-1': { role: 'Aktor: Publik', title: 'Landing Page dan Simulasi Tarif Ongkir' },
    'screen-2': { role: 'Aktor: Publik', title: 'Autentikasi Multi-Role dan Consent UU PDP' },
    'screen-3': { role: 'Aktor: Customer', title: 'Form Booking Servis dan Peta Lokasi' },
    'screen-4': { role: 'Aktor: Customer', title: 'Radar Matching dan Kandidat Teknisi' },
    'screen-5': { role: 'Aktor: Teknisi', title: 'Dashboard Teknisi, Status Online dan Order Masuk' },
    'screen-6': { role: 'Aktor: Teknisi', title: 'Form Diagnosis, Rincian Biaya dan Upload QC' },
    'screen-7': { role: 'Aktor: Customer', title: 'Tracking Enam Status, Approval Gate dan Checkout Snap' },
    'screen-8': { role: 'Aktor: Semua Role', title: 'E-Receipt, Sertifikat Garansi, Ulasan dan Pusat Admin' },
  };

  const DEVICE_CATEGORIES = {
    HP: [
      { id: 1, name: 'Ganti LCD atau Layar Retak', base: 1250000 },
      { id: 2, name: 'Ganti Baterai dan Kalibrasi', base: 320000 },
      { id: 3, name: 'Perbaikan Port Charging atau IC Charger', base: 280000 },
      { id: 4, name: 'Mati Total atau Korsleting Motherboard', base: 650000 },
    ],
    Laptop: [
      { id: 5, name: 'Ganti Panel LCD atau IPS Laptop', base: 1450000 },
      { id: 6, name: 'Upgrade SSD atau RAM dan Instalasi OS', base: 450000 },
      { id: 7, name: 'Ganti Keyboard dan Cleaning Thermal Paste', base: 380000 },
      { id: 8, name: 'Perbaikan Engsel atau Kipas Overheat', base: 350000 },
    ],
  };

  const MOCK_ADDRESSES = [
    { addr: 'Jl. Ir. H. Juanda No. 112, Dago, Bandung', lat: -6.8914, lng: 107.6132, dist: 2.4 },
    { addr: 'Jl. Cihampelas No. 85, Coblong, Bandung', lat: -6.8962, lng: 107.6041, dist: 3.1 },
    { addr: 'Jl. Riau No. 64, Bandung Wetan, Bandung', lat: -6.9061, lng: 107.6188, dist: 4.6 },
    { addr: 'Jl. Setiabudi No. 142, Sukasari, Bandung', lat: -6.8689, lng: 107.5934, dist: 6.2 },
    { addr: 'Jl. Buah Batu No. 210, Lengkong, Bandung', lat: -6.9425, lng: 107.6261, dist: 8.8 },
  ];

  const state = {
    activeScreen: 'screen-1',
    simMethod: 'pickup',
    simDistance: 4.2,

    authMode: 'register',
    authRole: 'customer',

    deviceType: 'HP',
    deviceModel: 'iPhone 13 Pro 256GB',
    bookMethod: 'pickup',
    bookDistance: 2.4,

    onlyAvailableSlots: true,
    radarPaused: false,
    selectedTechId: 1,
    technicians: [
      {
        id: 1,
        workshop: 'Sinar Tech Repair Lab',
        owner: 'Raka Pratama',
        distance: 2.4,
        activeOrders: 1,
        online: true,
        rating: 4.9,
        reviews: 64,
        x: 34,
        y: 35,
      },
      {
        id: 2,
        workshop: 'Dago Microsoldering Studio',
        owner: 'Dimas Nugraha',
        distance: 4.8,
        activeOrders: 0,
        online: true,
        rating: 4.8,
        reviews: 41,
        x: 68,
        y: 30,
      },
      {
        id: 3,
        workshop: 'Cihampelas Device Care',
        owner: 'Fajar Hidayat',
        distance: 7.3,
        activeOrders: 1,
        online: true,
        rating: 4.7,
        reviews: 38,
        x: 72,
        y: 68,
      },
      {
        id: 4,
        workshop: 'Setiabudi Pro Fix',
        owner: 'Budi Santoso',
        distance: 9.5,
        activeOrders: 2,
        online: true,
        rating: 4.9,
        reviews: 52,
        x: 24,
        y: 66,
      },
    ],

    techOnline: true,
    techActiveSlots: 1,
    hasIncomingOrder: true,
    k5SecondsLeft: 585,
    techOrders: [
      {
        code: 'ORD-20261212-001',
        device: 'iPhone 13 Pro 256GB',
        customer: 'Nadia Kusuma',
        status: 'Diproses (Tahap A)',
      },
    ],

    orderCode: 'ORD-20261212-001',
    midtransRetryCount: 0,
    orderState: 'DIPROSES_A',
    serviceFee: 250000,
    sparepartFee: 1050000,
    deliveryFee: 8000,
    diagNote:
      'Panel OLED dan digitizer retak di sudut kanan bawah. Fleksibel Face ID aman dan normal. Disarankan penggantian modul layar OLED Grade A lengkap dengan seal tahan debu.',
    qcUploaded: false,
    paymentSettled: false,
    deviceReturned: false,
    auditLogs: [
      { time: '10:02 WIB', status: 'Diajukan', actor: 'Nadia Kusuma (Customer)', note: 'Booking servis dibuat via Pickup & Delivery (2,4 km).' },
      { time: '10:05 WIB', status: 'Dikonfirmasi', actor: 'Sinar Tech Repair Lab', note: 'Teknisi menerima order; slot kuota terkunci (1/2).' },
      { time: '10:28 WIB', status: 'Dijemput atau Diantar', actor: 'Sinar Tech Repair Lab', note: 'Perangkat telah dijemput di Jl. Ir. H. Juanda No. 112.' },
      { time: '10:49 WIB', status: 'Diproses', actor: 'Sinar Tech Repair Lab', note: 'Diagnosis selesai. Rincian biaya dikirim ke Approval Gate.' },
    ],

    rating: 5,
    pendingTechs: [
      { id: 101, workshop: 'Antapani Gadget Clinic', owner: 'Hendri Wijaya', docs: 'KTP, Sertifikat BNSP, Foto Workshop' },
      { id: 102, workshop: 'Buah Batu Laptop Lab', owner: 'Rizky Maulana', docs: 'KTP, Sertifikat Mikro-Solder, Foto Workshop' },
    ],
    complaints: [
      {
        id: 1,
        orderCode: 'ORD-20261210-019',
        reporter: 'Arif Rahman',
        description: 'Baterai turun 15% dalam 20 menit setelah servis.',
        status: 'open',
      },
      {
        id: 2,
        orderCode: 'ORD-20261209-008',
        reporter: 'Sinta Dewi',
        description: 'Klaim garansi engsel laptop sedikit longgar kembali.',
        status: 'resolved',
      },
    ],
  };

  function showToast(message) {
    const stack = document.getElementById('toastStack');
    const toast = document.createElement('div');
    toast.className = 'x-toast';
    toast.textContent = message;
    stack.appendChild(toast);
    setTimeout(() => toast.remove(), 3200);
  }

  function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('is-open');
  }

  function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('is-open');
  }

  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
  });

  document.querySelectorAll('.x-modal-backdrop').forEach((backdrop) => {
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) backdrop.classList.remove('is-open');
    });
  });

  function navigateTo(screenId) {
    if (!SCREEN_META[screenId]) return;
    state.activeScreen = screenId;

    document.querySelectorAll('.screen-panel').forEach((panel) => {
      panel.classList.toggle('is-active', panel.id === screenId);
    });

    document.querySelectorAll('.screen-pill').forEach((pill) => {
      const active = pill.dataset.screen === screenId;
      pill.classList.toggle('is-active', active);
      pill.setAttribute('aria-selected', String(active));
    });

    document.querySelectorAll('.mobile-dock__btn').forEach((btn) => {
      btn.classList.toggle('is-active', btn.dataset.goto === screenId);
    });

    document.getElementById('activeRoleMeta').textContent = SCREEN_META[screenId].role;
    document.getElementById('activeScreenTitle').textContent = SCREEN_META[screenId].title;
    window.scrollTo({ top: 0 });
  }

  document.querySelectorAll('.screen-pill').forEach((pill) => {
    pill.addEventListener('click', () => navigateTo(pill.dataset.screen));
  });

  document.querySelectorAll('[data-goto]').forEach((el) => {
    el.addEventListener('click', (e) => {
      if (el.tagName === 'A') e.preventDefault();
      navigateTo(el.dataset.goto);
    });
  });

  const toggleViewportBtn = document.getElementById('toggleViewportBtn');
  toggleViewportBtn.addEventListener('click', () => {
    const isMobile = document.body.classList.toggle('viewport-mobile');
    toggleViewportBtn.classList.toggle('is-active', isMobile);
  });

  const toggleThemeBtn = document.getElementById('toggleThemeBtn');
  const themeLabel = document.getElementById('themeLabel');
  toggleThemeBtn.addEventListener('click', () => {
    const html = document.documentElement;
    const isDark = html.getAttribute('data-theme') === 'dark';
    html.setAttribute('data-theme', isDark ? 'light' : 'dark');
    themeLabel.textContent = isDark ? 'Gelap' : 'Terang';
    toggleThemeBtn.classList.toggle('is-active', !isDark);
  });

  // =========================================================================
  // LAYAR 1: SIMULASI TARIF ONGKIR (K3)
  // =========================================================================
  function renderSimulator() {
    const fee = calculateDeliveryFee(state.simDistance, state.simMethod);
    document.getElementById('simDistanceLabel').textContent = state.simDistance.toFixed(1).replace('.', ',') + '\u00A0km';
    document.getElementById('simDeliveryPrice').textContent = formatRp(fee);
    document.getElementById('simMethodBadge').textContent = state.simMethod === 'dropoff' ? 'Drop-off Gratis' : 'Tarif PP';
    document.getElementById('simFormulaNote').textContent =
      state.simMethod === 'dropoff'
        ? 'Anda mengantar dan mengambil perangkat langsung ke workshop teknisi (Ongkir Rp0).'
        : 'Minimal Rp8.000 untuk jarak hingga 2\u00A0km, lalu Rp3.000 per km dibulatkan ke atas kelipatan Rp500.';

    document.querySelectorAll('[data-sim-method]').forEach((btn) => {
      btn.classList.toggle('is-active', btn.dataset.simMethod === state.simMethod);
    });
  }

  document.querySelectorAll('[data-sim-method]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.simMethod = btn.dataset.simMethod;
      renderSimulator();
    });
  });

  document.getElementById('simDistance').addEventListener('input', (e) => {
    state.simDistance = parseFloat(e.target.value);
    renderSimulator();
  });

  document.getElementById('useSimToBooking').addEventListener('click', () => {
    state.bookMethod = state.simMethod;
    state.bookDistance = state.simDistance;
    renderBookingFees();
    navigateTo('screen-3');
  });

  document.getElementById('ctaRegisterTech').addEventListener('click', () => {
    state.authMode = 'register';
    state.authRole = 'teknisi';
    renderAuth();
    navigateTo('screen-2');
  });

  // =========================================================================
  // LAYAR 2: AUTENTIKASI MULTI-ROLE & CONSENT UU PDP (K8)
  // =========================================================================
  function renderAuth() {
    document.querySelectorAll('[data-auth-mode]').forEach((b) => {
      b.classList.toggle('is-active', b.dataset.authMode === state.authMode);
    });
    document.querySelectorAll('[data-auth-role]').forEach((b) => {
      b.classList.toggle('is-active', b.dataset.authRole === state.authRole);
    });

    const isRegister = state.authMode === 'register';
    const isTech = state.authRole === 'teknisi';

    document.getElementById('authNameField').style.display = isRegister ? 'flex' : 'none';
    document.getElementById('pdpConsentBlock').style.display = isRegister ? 'flex' : 'none';
    document.getElementById('techDocFields').style.display = isRegister && isTech ? 'flex' : 'none';

    document.getElementById('googleOAuthBlock').style.display = isTech ? 'none' : 'flex';
    document.getElementById('techOAuthNotice').style.display = isTech ? 'block' : 'none';

    const btn = document.getElementById('authSubmitBtn');
    if (!isRegister) {
      btn.textContent = isTech ? 'Masuk ke Dashboard Teknisi' : 'Masuk sebagai Customer';
    } else {
      btn.textContent = isTech ? 'Ajukan Pendaftaran Mitra Teknisi' : 'Buat Akun Customer';
    }
  }

  document.querySelectorAll('[data-auth-mode]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.authMode = btn.dataset.authMode;
      renderAuth();
    });
  });

  document.querySelectorAll('[data-auth-role]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.authRole = btn.dataset.authRole;
      renderAuth();
    });
  });

  document.querySelectorAll('.doc-upload-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const status = btn.querySelector('.doc-status');
      status.textContent = 'Terunggah';
      status.style.color = 'var(--status-success)';
    });
  });

  document.getElementById('googleLoginBtn').addEventListener('click', () => {
    navigateTo('screen-3');
  });

  document.getElementById('authForm').addEventListener('submit', (e) => {
    e.preventDefault();
    if (state.authMode === 'register' && !document.getElementById('pdpCheckbox').checked) {
      showToast('Centang persetujuan Kebijakan Privasi dan UU PDP sebelum melanjutkan.');
      document.getElementById('pdpCheckbox').focus();
      return;
    }
    navigateTo(state.authRole === 'teknisi' ? 'screen-5' : 'screen-3');
  });

  // =========================================================================
  // LAYAR 3: FORM BOOKING & INTERACTIVE MAP
  // =========================================================================
  function populateDamageCategories() {
    const select = document.getElementById('damageCategory');
    const items = DEVICE_CATEGORIES[state.deviceType];
    select.innerHTML = items
      .map((item) => `<option value="${item.id}" data-base="${item.base}">${item.name}</option>`)
      .join('');
    updateBasePrice();
  }

  function updateBasePrice() {
    const select = document.getElementById('damageCategory');
    const opt = select.options[select.selectedIndex];
    if (opt) {
      document.getElementById('basePriceDisplay').textContent = formatRp(Number(opt.dataset.base));
    }
  }

  function renderBookingFees() {
    document.querySelectorAll('[data-book-method]').forEach((b) => {
      b.classList.toggle('is-active', b.dataset.bookMethod === state.bookMethod);
    });
    const fee = calculateDeliveryFee(state.bookDistance, state.bookMethod);
    document.getElementById('bookDistPreview').textContent = state.bookDistance.toFixed(1).replace('.', ',') + '\u00A0km';
    document.getElementById('bookOngkirPreview').textContent = formatRp(fee);
  }

  document.querySelectorAll('[data-device-type]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.deviceType = btn.dataset.deviceType;
      document.querySelectorAll('[data-device-type]').forEach((b) => b.classList.toggle('is-active', b === btn));
      document.getElementById('deviceModel').value = state.deviceType === 'HP' ? 'iPhone 13 Pro 256GB' : 'MacBook Air M2 13 inci';
      populateDamageCategories();
    });
  });

  document.getElementById('damageCategory').addEventListener('change', updateBasePrice);

  document.querySelectorAll('[data-book-method]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.bookMethod = btn.dataset.bookMethod;
      renderBookingFees();
    });
  });

  document.getElementById('problemPhotoBtn').addEventListener('click', () => {
    const filename = state.deviceType === 'HP' ? 'foto_kerusakan_hp.jpg' : 'foto_kerusakan_laptop.jpg';
    document.getElementById('problemPhotoMeta').innerHTML = `Terlampir: <code>${filename}</code>`;
  });

  const bookingMap = document.getElementById('bookingMap');
  const mapPin = document.getElementById('mapPin');
  bookingMap.addEventListener('click', (e) => {
    const rect = bookingMap.getBoundingClientRect();
    const xPct = Math.min(90, Math.max(10, ((e.clientX - rect.left) / rect.width) * 100));
    const yPct = Math.min(72, Math.max(18, ((e.clientY - rect.top) / rect.height) * 100));
    mapPin.style.left = `${xPct}%`;
    mapPin.style.top = `${yPct}%`;

    const pick = MOCK_ADDRESSES[Math.floor((xPct / 100) * MOCK_ADDRESSES.length) % MOCK_ADDRESSES.length];
    state.bookDistance = pick.dist;
    document.getElementById('mapAddressText').textContent = pick.addr;
    document.getElementById('mapCoordText').innerHTML = `<code class="code-id">${pick.lat.toFixed(4)}, ${pick.lng.toFixed(4)}</code> (Nominatim OSM)`;
    renderBookingFees();
  });

  document.getElementById('submitBookingBtn').addEventListener('click', () => {
    state.deviceModel = document.getElementById('deviceModel').value.trim() || 'Perangkat Customer';
    renderRadar();
    navigateTo('screen-4');
  });

  // =========================================================================
  // LAYAR 4: RADAR MATCHING & CANDIDATE LEDGER
  // =========================================================================
  function getSlotBadgeClass(count) {
    if (count === 0) return 'x-capacity-badge--open';
    if (count === 1) return 'x-capacity-badge--half';
    return 'x-capacity-badge--full';
  }

  function renderRadar() {
    const blipsLayer = document.getElementById('radarBlipsLayer');
    const listEl = document.getElementById('techCandidateList');
    const filtered = state.technicians.filter((t) => !state.onlyAvailableSlots || t.activeOrders < 2);

    document.getElementById('radarMatchCount').textContent = `${filtered.filter((t) => t.activeOrders < 2).length} kandidat terverifikasi tersedia, diurutkan berdasarkan jarak.`;
    document.getElementById('radarDeviceSummary').textContent = state.deviceModel;
    document.getElementById('radarMethodSummary').textContent = state.bookMethod === 'dropoff' ? 'Drop-off (Rp0)' : 'Pickup & Delivery';

    blipsLayer.innerHTML = filtered
      .map((t) => {
        const selected = t.id === state.selectedTechId;
        return `
          <button type="button" class="radar-blip ${selected ? 'is-selected' : ''}"
            style="left:${t.x}%; top:${t.y}%;" data-select-tech="${t.id}">
            ${t.distance.toFixed(1).replace('.', ',')}\u00A0km
          </button>`;
      })
      .join('');

    listEl.innerHTML = filtered
      .map((t) => {
        const isFull = t.activeOrders >= 2;
        const ongkir = calculateDeliveryFee(t.distance, state.bookMethod);
        const selected = t.id === state.selectedTechId;
        return `
          <div class="tech-row ${selected ? 'is-selected' : ''} ${isFull ? 'is-disabled' : ''}">
            <div class="row-between">
              <div>
                <strong>${t.workshop}</strong>
                <div class="muted">Mitra ${t.owner}, rating ${t.rating} (${t.reviews} ulasan)</div>
              </div>
              <span class="x-capacity-badge ${getSlotBadgeClass(t.activeOrders)}">Slot ${t.activeOrders}/2</span>
            </div>
            <div class="row-between">
              <span class="muted">Jarak <strong class="tabular">${t.distance.toFixed(1).replace('.', ',')}\u00A0km</strong>, ongkir <strong class="tabular">${formatRp(ongkir)}</strong></span>
              <button type="button" class="btn btn--primary btn--sm" data-choose-tech="${t.id}" ${isFull ? 'disabled' : ''}>
                ${isFull ? 'Kuota Penuh' : 'Pilih Teknisi'}
              </button>
            </div>
          </div>`;
      })
      .join('');

    blipsLayer.querySelectorAll('[data-select-tech]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.selectedTechId = Number(btn.dataset.selectTech);
        renderRadar();
      });
    });

    listEl.querySelectorAll('[data-choose-tech]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const tech = state.technicians.find((x) => x.id === Number(btn.dataset.chooseTech));
        if (!tech) return;
        state.selectedTechId = tech.id;
        state.deliveryFee = calculateDeliveryFee(tech.distance, state.bookMethod);
        document.getElementById('trackTechName').textContent = tech.workshop;
        renderDiagnosisK1();
        renderTracking();
        navigateTo('screen-7');
      });
    });
  }

  const filterSlotSwitch = document.getElementById('filterSlotSwitch');
  function toggleSlotFilter() {
    state.onlyAvailableSlots = !state.onlyAvailableSlots;
    filterSlotSwitch.classList.toggle('is-on', state.onlyAvailableSlots);
    filterSlotSwitch.setAttribute('aria-checked', String(state.onlyAvailableSlots));
    renderRadar();
  }
  filterSlotSwitch.addEventListener('click', toggleSlotFilter);
  filterSlotSwitch.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleSlotFilter(); }
  });

  const pauseRadarBtn = document.getElementById('pauseRadarBtn');
  pauseRadarBtn.addEventListener('click', () => {
    state.radarPaused = !state.radarPaused;
    document.getElementById('radarCanvas').classList.toggle('is-paused', state.radarPaused);
    pauseRadarBtn.textContent = state.radarPaused ? 'Jalankan Radar' : 'Jeda Radar';
  });

  // =========================================================================
  // LAYAR 5: DASHBOARD TEKNISI, TOGGLE ONLINE & SLOT 2/2 LOCK
  // =========================================================================
  function renderTechDashboard() {
    const switchEl = document.getElementById('techOnlineSwitch');
    switchEl.classList.toggle('is-on', state.techOnline);
    switchEl.setAttribute('aria-checked', String(state.techOnline));
    document.getElementById('techOnlineLabel').textContent = state.techOnline ? 'Online' : 'Offline';
    document.getElementById('techOnlineSub').textContent = state.techOnline
      ? 'Aktif tampil di radar customer terdekat.'
      : 'Disembunyikan sementara dari radar pencarian.';

    const badge = document.getElementById('techSlotBadge');
    badge.textContent = `Slot ${state.techActiveSlots}/2`;
    badge.className = `x-capacity-badge ${getSlotBadgeClass(state.techActiveSlots)}`;

    const bars = document.getElementById('techSlotBars').children;
    for (let i = 0; i < 2; i++) {
      bars[i].className = 'slot-bar';
      if (i < state.techActiveSlots) {
        bars[i].classList.add(state.techActiveSlots === 2 ? 'is-full' : 'is-filled');
      }
    }

    document.getElementById('techSlotHint').textContent =
      state.techActiveSlots >= 2
        ? 'Kuota penuh (2/2). Order baru dikunci sampai perangkat dikembalikan.'
        : `Tersisa ${2 - state.techActiveSlots} slot order baru.`;

    document.getElementById('incomingOrderCard').style.display = state.hasIncomingOrder ? 'flex' : 'none';
    document.getElementById('incomingEmptyMsg').style.display = state.hasIncomingOrder ? 'none' : 'block';
    document.getElementById('acceptOrderBtn').disabled = state.techActiveSlots >= 2 || !state.techOnline;

    const listEl = document.getElementById('activeTechOrdersList');
    listEl.innerHTML = state.techOrders
      .map(
        (o) => `
      <div class="ledger-row">
        <div>
          <code>${o.code}</code>
          <div><strong>${o.device}</strong></div>
          <span class="muted">${o.customer} (${o.status})</span>
        </div>
        <button type="button" class="btn btn--glass btn--sm" data-open-diag="${o.code}">Buka Diagnosis</button>
      </div>`
      )
      .join('');

    listEl.querySelectorAll('[data-open-diag]').forEach((b) => {
      b.addEventListener('click', () => navigateTo('screen-6'));
    });

    renderAdminPanel();
  }

  const techOnlineSwitch = document.getElementById('techOnlineSwitch');
  function toggleTechOnline() {
    state.techOnline = !state.techOnline;
    renderTechDashboard();
  }
  techOnlineSwitch.addEventListener('click', toggleTechOnline);
  techOnlineSwitch.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleTechOnline(); }
  });

  document.getElementById('acceptOrderBtn').addEventListener('click', () => {
    if (state.techActiveSlots >= 2) {
      showToast('Kuota aktif sudah penuh (2/2). Selesaikan satu order dahulu.');
      return;
    }
    state.techActiveSlots += 1;
    state.hasIncomingOrder = false;
    state.techOrders.push({
      code: 'ORD-20261212-004',
      device: 'iPhone 13 Pro 256GB',
      customer: 'Nadia Kusuma',
      status: 'Dikonfirmasi',
    });
    renderTechDashboard();
  });

  document.getElementById('rejectIncomingBtn').addEventListener('click', () => {
    state.hasIncomingOrder = false;
    renderTechDashboard();
  });

  document.getElementById('resetSlotDemoBtn').addEventListener('click', () => {
    state.techActiveSlots = 1;
    state.hasIncomingOrder = true;
    state.k5SecondsLeft = 585;
    state.techOrders = state.techOrders.slice(0, 1);
    renderTechDashboard();
  });

  setInterval(() => {
    if (!state.hasIncomingOrder) return;
    state.k5SecondsLeft = state.k5SecondsLeft > 0 ? state.k5SecondsLeft - 1 : 600;
    const m = String(Math.floor(state.k5SecondsLeft / 60)).padStart(2, '0');
    const s = String(state.k5SecondsLeft % 60).padStart(2, '0');
    const el = document.getElementById('k5Countdown');
    if (el) el.textContent = `${m}:${s}`;
  }, 1000);

  // =========================================================================
  // LAYAR 6: DIAGNOSIS, K1 CALCULATOR & QC UPLOAD (K2)
  // =========================================================================
  function renderDiagnosisK1() {
    const calc = calculateOrderSplit(state.serviceFee, state.sparepartFee, state.deliveryFee);
    document.getElementById('k1SubTotal').textContent = formatRp(calc.serviceFee + calc.sparepartFee);
    document.getElementById('k1Delivery').textContent = formatRp(calc.deliveryFee);
    document.getElementById('k1TotalAmount').textContent = formatRp(calc.totalAmount);
    document.getElementById('k1PlatformFee').textContent = formatRp(calc.platformFee);
    document.getElementById('k1TechEarning').textContent = formatRp(calc.technicianEarning);

    const approved = ['DIPROSES_B', 'SELESAI', 'BERGARANSI'].includes(state.orderState);
    document.getElementById('qcGateGuard').style.display = approved ? 'none' : 'flex';
    document.getElementById('qcUploadSection').style.display = approved ? 'flex' : 'none';

    const diagBadge = document.getElementById('diagApprovalBadge');
    if (state.orderState === 'DIBATALKAN') {
      diagBadge.className = 'status-pill status-pill--danger';
      diagBadge.textContent = 'Ditolak customer';
    } else if (approved) {
      diagBadge.className = 'status-pill status-pill--success';
      diagBadge.textContent = 'Disetujui customer';
    } else {
      diagBadge.className = 'status-pill status-pill--warning';
      diagBadge.textContent = 'Menunggu persetujuan';
    }

    if (state.qcUploaded) {
      document.getElementById('qcTimestamp').textContent = 'qc_iphone13pro_ok.jpg';
      document.getElementById('qcPhotoLabel').textContent = 'Foto QC Terunggah (Siap Dibayar)';
    } else {
      document.getElementById('qcTimestamp').textContent = 'Belum diunggah';
      document.getElementById('qcPhotoLabel').textContent = 'Unggah Foto Hasil Perbaikan';
    }

    const returnBtn = document.getElementById('confirmDeviceReturnedBtn');
    returnBtn.disabled = !state.paymentSettled || state.deviceReturned;
    returnBtn.textContent = state.deviceReturned
      ? 'Perangkat Kembali dan Slot Dilepas (1x)'
      : 'Konfirmasi Perangkat Dikembalikan';

    document.getElementById('receiptService').textContent = formatRp(calc.serviceFee);
    document.getElementById('receiptSparepart').textContent = formatRp(calc.sparepartFee);
    document.getElementById('receiptDelivery').textContent = formatRp(calc.deliveryFee);
    document.getElementById('receiptTotal').textContent = formatRp(calc.totalAmount);
  }

  document.getElementById('inputServiceFee').addEventListener('input', (e) => {
    state.serviceFee = Number(e.target.value) || 0;
    renderDiagnosisK1();
    renderTracking();
  });

  document.getElementById('inputSparepartFee').addEventListener('input', (e) => {
    state.sparepartFee = Number(e.target.value) || 0;
    renderDiagnosisK1();
    renderTracking();
  });

  document.getElementById('sendEstimationBtn').addEventListener('click', () => {
    state.diagNote = document.getElementById('diagNote').value.trim();
    state.orderState = 'DIPROSES_A';
    state.qcUploaded = false;
    state.paymentSettled = false;
    renderDiagnosisK1();
    renderTracking();
    navigateTo('screen-7');
  });

  document.getElementById('quickApproveFromTech').addEventListener('click', () => navigateTo('screen-7'));

  document.getElementById('uploadQcBtn').addEventListener('click', () => {
    state.qcUploaded = true;
    state.orderState = 'DIPROSES_B';
    state.auditLogs.push({
      time: '11:34 WIB',
      status: 'Diproses (QC)',
      actor: 'Sinar Tech Repair Lab',
      note: 'Foto bukti Quality Control diunggah. Pembayaran Midtrans kini dibuka.',
    });
    renderDiagnosisK1();
    renderTracking();
  });

  document.getElementById('confirmDeviceReturnedBtn').addEventListener('click', () => {
    state.deviceReturned = true;
    state.orderState = 'BERGARANSI';
    if (state.techActiveSlots > 0) state.techActiveSlots -= 1;
    state.auditLogs.push({
      time: '12:05 WIB',
      status: 'Bergaransi',
      actor: 'Sistem dan Teknisi',
      note: 'Perangkat dikonfirmasi kembali (slot_released_at terisi). Garansi aktif.',
    });
    renderTechDashboard();
    renderDiagnosisK1();
    renderTracking();
  });

  // =========================================================================
  // LAYAR 7: TRACKING 6 STATUS, APPROVAL GATE & MIDTRANS SNAP MODAL
  // =========================================================================
  function renderTracking() {
    const calc = calculateOrderSplit(state.serviceFee, state.sparepartFee, state.deliveryFee);

    document.getElementById('trackDiagNote').textContent = state.diagNote;
    document.getElementById('trackServiceFee').textContent = formatRp(calc.serviceFee);
    document.getElementById('trackSparepartFee').textContent = formatRp(calc.sparepartFee);
    document.getElementById('trackDeliveryFee').textContent = formatRp(calc.deliveryFee);
    document.getElementById('trackTotalFee').textContent = formatRp(calc.totalAmount);

    const stepMap = {
      DIAJUKAN: 0,
      DIKONFIRMASI: 1,
      DIJEMPUT_DIANTAR: 2,
      DIPROSES_A: 3,
      DIPROSES_B: 3,
      SELESAI: 4,
      BERGARANSI: 5,
      DIBATALKAN: 3,
    };
    const currentIdx = stepMap[state.orderState] ?? 3;
    const isCancelled = state.orderState === 'DIBATALKAN';

    document.querySelectorAll('#statusStepperList .stepper-item').forEach((item, idx) => {
      item.className = 'stepper-item';
      if (isCancelled && idx === 3) {
        item.classList.add('is-cancelled');
      } else if (idx < currentIdx) {
        item.classList.add('is-done');
      } else if (idx === currentIdx) {
        item.classList.add('is-current');
      }
    });

    document.getElementById('stepperFill').style.transform = `scaleX(${isCancelled ? 0.5 : currentIdx / 5})`;

    const badge = document.getElementById('trackCurrentBadge');
    const approvalPill = document.getElementById('approvalStatusPill');
    const approvalActions = document.getElementById('approvalActions');
    const cancelledNotice = document.getElementById('cancelledNotice');
    const paymentSection = document.getElementById('paymentSection');
    const paidReadySection = document.getElementById('paidReadySection');

    approvalActions.style.display = 'none';
    cancelledNotice.style.display = 'none';
    paymentSection.style.display = 'none';
    paidReadySection.style.display = 'none';

    if (state.orderState === 'DIPROSES_A') {
      badge.className = 'status-pill status-pill--warning';
      badge.textContent = 'Diproses (Approval Gate)';
      approvalPill.className = 'status-pill status-pill--warning';
      approvalPill.textContent = 'Menunggu persetujuan';
      approvalActions.style.display = 'flex';
    } else if (state.orderState === 'DIPROSES_B') {
      badge.className = 'status-pill status-pill--info';
      badge.textContent = 'Diproses (QC siap bayar)';
      approvalPill.className = 'status-pill status-pill--success';
      approvalPill.textContent = 'Estimasi disetujui';
      paymentSection.style.display = 'flex';
    } else if (state.orderState === 'SELESAI' || state.orderState === 'BERGARANSI') {
      badge.className = 'status-pill status-pill--success';
      badge.textContent = state.orderState === 'BERGARANSI' ? 'Bergaransi (Aktif)' : 'Selesai (Lunas)';
      approvalPill.className = 'status-pill status-pill--success';
      approvalPill.textContent = 'Lunas dan bergaransi';
      paidReadySection.style.display = 'flex';
    } else if (isCancelled) {
      badge.className = 'status-pill status-pill--danger';
      badge.textContent = 'Dibatalkan';
      approvalPill.className = 'status-pill status-pill--danger';
      approvalPill.textContent = 'Estimasi ditolak';
      cancelledNotice.style.display = 'block';
    }

    const logList = document.getElementById('auditLogList');
    logList.innerHTML = state.auditLogs
      .slice()
      .reverse()
      .map(
        (log) => `
      <div class="ledger-row" style="flex-direction: column; align-items: flex-start;">
        <div class="row-between" style="width: 100%;">
          <strong>${log.status}</strong>
          <span class="muted tabular">${log.time}</span>
        </div>
        <span class="muted">${log.note}</span>
        <span class="muted">Oleh: ${log.actor}</span>
      </div>`
      )
      .join('');
  }

  document.querySelectorAll('[data-set-state]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.setState;
      state.orderState = target;
      state.qcUploaded = target === 'DIPROSES_B' || target === 'BERGARANSI';
      state.paymentSettled = target === 'BERGARANSI';
      renderDiagnosisK1();
      renderTracking();
    });
  });

  document.getElementById('approveEstimationBtn').addEventListener('click', () => {
    state.orderState = 'DIPROSES_B';
    state.qcUploaded = true;
    state.auditLogs.push({
      time: '10:55 WIB',
      status: 'Approval disetujui',
      actor: 'Nadia Kusuma (Customer)',
      note: 'Customer menyetujui rincian biaya. Perbaikan dijalankan dan foto QC diunggah.',
    });
    renderDiagnosisK1();
    renderTracking();
  });

  document.getElementById('rejectEstimationBtn').addEventListener('click', () => {
    state.orderState = 'DIBATALKAN';
    state.auditLogs.push({
      time: '10:55 WIB',
      status: 'Dibatalkan',
      actor: 'Nadia Kusuma (Customer)',
      note: 'Estimasi ditolak tanpa biaya penalti (K6). Perangkat dijadwalkan kembali.',
    });
    renderDiagnosisK1();
    renderTracking();
  });

  function updateSnapModalLabels() {
    const calc = calculateOrderSplit(state.serviceFee, state.sparepartFee, state.deliveryFee);
    const suffix = state.midtransRetryCount > 0 ? `-R${state.midtransRetryCount + 1}` : '';
    const midId = `${state.orderCode}${suffix}`;
    document.getElementById('snapOrderIdLabel').textContent = midId;
    document.getElementById('receiptMidtransId').textContent = midId;
    document.getElementById('snapAmountLabel').textContent = formatRp(calc.totalAmount);
  }

  document.getElementById('openSnapBtn').addEventListener('click', () => {
    updateSnapModalLabels();
    openModal('snapModal');
  });

  document.getElementById('simulateSnapRetryBtn').addEventListener('click', () => {
    state.midtransRetryCount += 1;
    updateSnapModalLabels();
  });

  document.getElementById('simulateSnapSuccessBtn').addEventListener('click', () => {
    state.paymentSettled = true;
    state.orderState = 'BERGARANSI';
    state.auditLogs.push({
      time: '11:48 WIB',
      status: 'Selesai dan Bergaransi',
      actor: 'Midtrans Webhook (SHA-512)',
      note: 'Pembayaran lunas terverifikasi. E-receipt dan sertifikat garansi 30 hari terbit.',
    });
    closeModal('snapModal');
    renderDiagnosisK1();
    renderTracking();
  });

  // =========================================================================
  // LAYAR 8: E-RECEIPT, GARANSI, ULASAN & PUSAT ADMIN
  // =========================================================================
  document.querySelectorAll('[data-s8-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.s8Tab;
      document.querySelectorAll('[data-s8-tab]').forEach((b) => b.classList.toggle('is-active', b === btn));
      document.getElementById('s8CustomerView').style.display = target === 'customer-receipt' ? 'grid' : 'none';
      document.getElementById('s8AdminView').style.display = target === 'admin-panel' ? 'grid' : 'none';
    });
  });

  const STAR_TEXTS = {
    1: '1 dari 5 (Kurang memuaskan)',
    2: '2 dari 5 (Cukup)',
    3: '3 dari 5 (Baik)',
    4: '4 dari 5 (Memuaskan)',
    5: '5 dari 5 (Sangat memuaskan)',
  };

  document.querySelectorAll('#starRow .star-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.rating = Number(btn.dataset.star);
      document.querySelectorAll('#starRow .star-btn').forEach((s) => {
        s.classList.toggle('is-lit', Number(s.dataset.star) <= state.rating);
      });
      document.getElementById('starLabel').textContent = STAR_TEXTS[state.rating];
    });
  });

  document.getElementById('submitReviewBtn').addEventListener('click', () => {
    showToast(`Rating ${state.rating} dari 5 dicatat pada pratinjau ulasan lokal.`);
  });

  document.getElementById('openComplaintModalBtn').addEventListener('click', () => openModal('complaintModal'));
  document.getElementById('openPdpDeleteModalBtn').addEventListener('click', () => openModal('pdpDeleteModal'));

  document.getElementById('submitComplaintBtn').addEventListener('click', () => {
    const desc = document.getElementById('complaintText').value.trim();
    if (!desc) {
      showToast('Tuliskan detail kendala perangkat terlebih dahulu.');
      document.getElementById('complaintText').focus();
      return;
    }
    state.complaints.unshift({
      id: Date.now(),
      orderCode: state.orderCode,
      reporter: 'Nadia Kusuma',
      description: desc,
      status: 'open',
    });
    document.getElementById('complaintText').value = '';
    closeModal('complaintModal');
    renderAdminPanel();
    showToast('Komplain ditambahkan ke tabel Pusat Admin.');
  });

  document.getElementById('confirmPdpDeleteBtn').addEventListener('click', () => {
    closeModal('pdpDeleteModal');
    showToast('Pratinjau UU PDP: identitas pengguna dianonimisasi, catatan finansial tetap utuh.');
  });

  function renderAdminPanel() {
    document.getElementById('adminPendingCount').textContent = String(state.pendingTechs.length);

    const verifyList = document.getElementById('adminVerifyList');
    if (state.pendingTechs.length === 0) {
      verifyList.innerHTML = '<div class="muted">Seluruh pengajuan dokumen mitra telah diverifikasi.</div>';
    } else {
      verifyList.innerHTML = state.pendingTechs
        .map(
          (t) => `
        <div class="ledger-row" style="flex-direction: column; align-items: flex-start;">
          <div class="row-between" style="width: 100%;">
            <strong>${t.workshop}</strong>
            <span class="status-pill status-pill--warning">Menunggu</span>
          </div>
          <span class="muted">Pemilik ${t.owner}. Berkas: ${t.docs}.</span>
          <div class="row-wrap">
            <button type="button" class="btn btn--glass btn--sm" data-verify-approve="${t.id}">Setujui Mitra</button>
            <button type="button" class="btn btn--danger-soft btn--sm" data-verify-reject="${t.id}">Tolak</button>
          </div>
        </div>`
        )
        .join('');

      verifyList.querySelectorAll('[data-verify-approve]').forEach((b) => {
        b.addEventListener('click', () => {
          const id = Number(b.dataset.verifyApprove);
          state.pendingTechs = state.pendingTechs.filter((x) => x.id !== id);
          renderAdminPanel();
        });
      });

      verifyList.querySelectorAll('[data-verify-reject]').forEach((b) => {
        b.addEventListener('click', () => {
          const id = Number(b.dataset.verifyReject);
          state.pendingTechs = state.pendingTechs.filter((x) => x.id !== id);
          renderAdminPanel();
        });
      });
    }

    const quotaBody = document.getElementById('adminQuotaBody');
    const syncedTechs = state.technicians.map((t) =>
      t.id === 1 ? { ...t, activeOrders: state.techActiveSlots, online: state.techOnline } : t
    );
    quotaBody.innerHTML = syncedTechs
      .map(
        (t) => `
      <tr>
        <td><strong>${t.workshop}</strong></td>
        <td><span class="status-pill ${t.online ? 'status-pill--success' : 'status-pill--warning'}">${t.online ? 'Online' : 'Offline'}</span></td>
        <td><span class="x-capacity-badge ${getSlotBadgeClass(t.activeOrders)}">${t.activeOrders}/2</span></td>
      </tr>`
      )
      .join('');

    const compBody = document.getElementById('adminComplaintsBody');
    compBody.innerHTML = state.complaints
      .map(
        (c) => `
      <tr>
        <td><code>${c.orderCode}</code></td>
        <td>${c.reporter}</td>
        <td>${c.description}</td>
        <td><span class="status-pill ${c.status === 'resolved' ? 'status-pill--success' : 'status-pill--warning'}">${c.status === 'resolved' ? 'Selesai' : 'Terbuka'}</span></td>
        <td>
          ${
            c.status === 'resolved'
              ? '<span class="muted">Tertangani</span>'
              : `<button type="button" class="btn btn--glass btn--sm" data-resolve-comp="${c.id}">Selesaikan</button>`
          }
        </td>
      </tr>`
      )
      .join('');

    compBody.querySelectorAll('[data-resolve-comp]').forEach((b) => {
      b.addEventListener('click', () => {
        const comp = state.complaints.find((x) => x.id === Number(b.dataset.resolveComp));
        if (comp) {
          comp.status = 'resolved';
          renderAdminPanel();
        }
      });
    });
  }

  renderSimulator();
  renderAuth();
  populateDamageCategories();
  renderBookingFees();
  renderRadar();
  renderTechDashboard();
  renderDiagnosisK1();
  renderTracking();
  renderAdminPanel();
})();
