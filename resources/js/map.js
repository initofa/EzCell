import L from 'leaflet';
import { api, debounce } from './api';

/**
 * Pemilih lokasi: peta Leaflet + pin yang dapat digeser + reverse geocoding Nominatim
 * lewat proxy server (R10: User-Agent identitas aplikasi + debounce + cache).
 */
export function pinMap({ lat, lng, address = '' }) {
  return {
    lat, lng, address,
    busy: false,
    map: null,
    marker: null,

    init() {
      this.$nextTick(() => this.mount());
    },

    mount() {
      const el = this.$refs.map;
      if (!el || this.map) return;

      this.map = L.map(el).setView([this.lat, this.lng], 14);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
      }).addTo(this.map);

      const icon = L.divIcon({ className: '', html: '<div class="ezcell-leaflet-pin"></div>', iconSize: [34, 34], iconAnchor: [17, 34] });
      this.marker = L.marker([this.lat, this.lng], { draggable: true, icon }).addTo(this.map);

      this.map.on('click', (e) => this.setPin(e.latlng.lat, e.latlng.lng));
      this.marker.on('dragend', () => {
        const p = this.marker.getLatLng();
        this.setPin(p.lat, p.lng);
      });
      setTimeout(() => this.map.invalidateSize(), 150);
    },

    setPin(lat, lng, geocode = true) {
      this.lat = Number(lat.toFixed(6));
      this.lng = Number(lng.toFixed(6));
      this.marker.setLatLng([this.lat, this.lng]);
      this.map.panTo([this.lat, this.lng]);
      if (geocode) this.geocode();
    },

    geocode: debounce(function () {
      this.busy = true;
      api('/api/v1/geocode/reverse', { params: { lat: this.lat, lng: this.lng } })
        .then((r) => { this.address = r.address; })
        .catch(() => { this.address = `Koordinat ${this.lat}, ${this.lng}`; })
        .finally(() => { this.busy = false; });
    }, 1100),

    locateMe() {
      if (!navigator.geolocation) return;
      navigator.geolocation.getCurrentPosition(
        (pos) => { this.setPin(pos.coords.latitude, pos.coords.longitude); this.map.setView([this.lat, this.lng], 16); },
        () => this.$dispatch('toast', 'Izin lokasi ditolak. Geser pin secara manual.'),
        { enableHighAccuracy: true, timeout: 8000 },
      );
    },
  };
}
