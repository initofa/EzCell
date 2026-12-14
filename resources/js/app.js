import './bootstrap';
import Alpine from 'alpinejs';
import { api, rupiah, kmFmt, csrfToken } from './api';
import { pinMap } from './map';
import { radar } from './matching';
import { initImageCompression } from './image-compress';

/**
 * EzCell front-end: Blade + Alpine.js + Leaflet.js. Semua kalkulasi uang dilakukan di backend (API);
 * JavaScript hanya memformat dan menampilkan.
 */

// Shell: tema terang/gelap + toast
Alpine.data('shell', () => ({
  dark: document.documentElement.getAttribute('data-theme') === 'dark',
  toasts: [],
  toggleTheme() {
    this.dark = !this.dark;
    const theme = this.dark ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', theme);
    try { localStorage.setItem('ezcell-theme', theme); } catch (e) { /* mode privat */ }
  },
  pushToast(message) {
    const id = Date.now() + Math.random();
    this.toasts.push({ id, message });
    setTimeout(() => { this.toasts = this.toasts.filter((t) => t.id !== id); }, 4000);
  },
}));

// Layar 1: simulasi ongkir (angka dari API K3, bukan dihitung di browser)
Alpine.data('feeSimulator', () => ({
  method: 'pickup_delivery',
  distance: 4.2,
  fee: null,
  busy: false,
  init() {
    this.recalc();
    this.$watch('method', () => this.recalc());
    this.$watch('distance', () => this.recalc());
  },
  async recalc() {
    this.busy = true;
    try {
      const r = await api('/api/v1/calculate-fee', { params: { distance_km: this.distance, method: this.method } });
      this.fee = r.delivery_fee;
    } catch (e) {
      this.fee = null;
    } finally {
      this.busy = false;
    }
  },
  rupiah, km: kmFmt,
}));

// Layar 6: pratinjau K1 pada form diagnosis (dihitung backend)
Alpine.data('breakdownPreview', ({ delivery, service = 0, sparepart = 0 }) => ({
  service, sparepart, delivery, b: null, timer: null,
  init() {
    this.recalc();
    this.$watch('service', () => this.schedule());
    this.$watch('sparepart', () => this.schedule());
  },
  schedule() {
    clearTimeout(this.timer);
    this.timer = setTimeout(() => this.recalc(), 300);
  },
  async recalc() {
    const s = Math.max(0, parseInt(this.service, 10) || 0);
    const p = Math.max(0, parseInt(this.sparepart, 10) || 0);
    try {
      this.b = await api('/api/v1/calculate-breakdown', { params: { service_fee: s, sparepart_fee: p, delivery_fee: this.delivery } });
    } catch (e) {
      this.b = null;
    }
  },
  rupiah,
}));

// Hitung mundur batas respons 10 menit (K5); muat ulang saat habis agar lazy-check berjalan
Alpine.data('countdown', (seconds) => ({
  left: Math.max(0, Number(seconds) || 0),
  init() {
    this.t = setInterval(() => {
      this.left = Math.max(0, this.left - 1);
      if (this.left === 0) {
        clearInterval(this.t);
        setTimeout(() => window.location.reload(), 800);
      }
    }, 1000);
  },
  destroy() { clearInterval(this.t); },
  get label() {
    const m = String(Math.floor(this.left / 60)).padStart(2, '0');
    const s = String(this.left % 60).padStart(2, '0');
    return `${m}:${s}`;
  },
}));

// Layar 7: Midtrans Snap. Status lunas TIDAK diputuskan di sini; halaman hanya dimuat ulang (R5).
Alpine.data('snapPay', ({ url }) => ({
  busy: false,
  error: null,
  async pay() {
    this.busy = true;
    this.error = null;
    try {
      const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.message || 'Gagal membuat pembayaran.');

      await this.loadSnap(data.snap_js, data.client_key);
      window.snap.pay(data.snap_token, {
        onSuccess: () => window.location.reload(),
        onPending: () => window.location.reload(),
        onError: () => { this.error = 'Pembayaran gagal. Silakan coba lagi.'; this.busy = false; },
        onClose: () => { this.busy = false; },
      });
    } catch (e) {
      this.error = e.message;
      this.busy = false;
    }
  },
  loadSnap(src, clientKey) {
    return new Promise((resolve, reject) => {
      if (window.snap) return resolve();
      const s = document.createElement('script');
      s.src = src;
      s.setAttribute('data-client-key', clientKey);
      s.onload = resolve;
      s.onerror = () => reject(new Error('Gagal memuat Midtrans Snap.'));
      document.head.appendChild(s);
    });
  },
}));

Alpine.data('pinMap', pinMap);
Alpine.data('radar', radar);

window.Alpine = Alpine;
Alpine.start();
initImageCompression();
