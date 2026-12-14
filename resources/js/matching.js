import L from 'leaflet';
import { api, rupiah, kmFmt } from './api';

/**
 * Radar teknisi (Layar 4): konsumsi GET /api/v1/technicians/nearby (Haversine <= 15 km),
 * tampilkan kartu kandidat + marker peta, segarkan otomatis tiap 20 detik.
 */
export function radar({ lat, lng, method, initial = [] }) {
  return {
    lat, lng, method,
    items: initial,
    loading: false,
    error: null,
    map: null,
    layer: null,
    timer: null,

    init() {
      this.$nextTick(() => {
        this.mountMap();
        this.draw();
        this.refresh();
      });
      this.timer = setInterval(() => this.refresh(), 20000);
    },

    destroy() {
      clearInterval(this.timer);
    },

    mountMap() {
      const el = this.$refs.map;
      if (!el) return;
      this.map = L.map(el).setView([this.lat, this.lng], 13);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(this.map);
      this.layer = L.layerGroup().addTo(this.map);
      setTimeout(() => this.map.invalidateSize(), 150);
    },

    draw() {
      if (!this.map) return;
      this.layer.clearLayers();
      L.circleMarker([this.lat, this.lng], { radius: 9, weight: 3 }).addTo(this.layer).bindTooltip('Lokasi Anda');
      const pts = [[this.lat, this.lng]];
      this.items.forEach((t) => {
        if (t.latitude == null) return;
        L.marker([t.latitude, t.longitude]).addTo(this.layer).bindTooltip(t.workshop_name);
        pts.push([t.latitude, t.longitude]);
      });
      if (pts.length > 1) this.map.fitBounds(pts, { padding: [30, 30], maxZoom: 15 });
    },

    async refresh() {
      this.loading = true;
      try {
        const res = await api('/api/v1/technicians/nearby', { params: { lat: this.lat, lng: this.lng, method: this.method } });
        this.items = res.data;
        this.error = null;
        this.draw();
      } catch (e) {
        this.error = e.message;
      } finally {
        this.loading = false;
      }
    },

    rupiah, km: kmFmt,
  };
}
