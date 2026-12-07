<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    locations: {
        type: Array,
        default: () => [],
    },
    initialLat: {
        type: Number,
        default: -6.5971,
    },
    initialLng: {
        type: Number,
        default: 106.806,
    },
});

const emit = defineEmits(['select']);

const mapEl = ref(null);
const searchInput = ref('');
const statusText = ref('Klik peta atau geser pin untuk memilih titik lokasi.');
const isBusy = ref(false);
const coords = ref(null);

let mapInstance = null;
let markerInstance = null;

const loadLeaflet = () =>
    new Promise((resolve, reject) => {
        if (typeof window !== 'undefined' && window.L) {
            resolve(window.L);
            return;
        }

        if (!document.getElementById('leaflet-css')) {
            const link = document.createElement('link');
            link.id = 'leaflet-css';
            link.rel = 'stylesheet';
            link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
            document.head.appendChild(link);
        }

        const existingScript = document.getElementById('leaflet-js');
        if (existingScript) {
            existingScript.addEventListener('load', () => resolve(window.L), {
                once: true,
            });
            existingScript.addEventListener(
                'error',
                () => reject(new Error('Gagal memuat peta.')),
                { once: true },
            );
            return;
        }

        const script = document.createElement('script');
        script.id = 'leaflet-js';
        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        script.onload = () => resolve(window.L);
        script.onerror = () => reject(new Error('Gagal memuat peta.'));
        document.head.appendChild(script);
    });

const normalizeName = (val) =>
    String(val ?? '')
        .toLowerCase()
        .replace(/^(kota|kabupaten|kab\.?|regency|city of)\s+/gi, '')
        .trim();

const matchLocation = (addr) => {
    if (!props.locations.length || !addr) {
        return null;
    }

    const candidates = [addr.city, addr.town, addr.county, addr.municipality]
        .map(normalizeName)
        .filter(Boolean);

    if (!candidates.length) {
        return null;
    }

    return (
        props.locations.find((loc) => {
            const locCity = normalizeName(loc.city);
            return candidates.some(
                (c) => locCity.includes(c) || c.includes(locCity),
            );
        }) ?? null
    );
};

const reverseGeocode = async (lat, lng) => {
    isBusy.value = true;
    statusText.value = 'Mengambil detail alamat...';
    coords.value = { lat: Number(lat.toFixed(7)), lng: Number(lng.toFixed(7)) };

    try {
        const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&addressdetails=1&accept-language=id`;
        const res = await fetch(url);
        if (!res.ok) {
            throw new Error('HTTP error');
        }
        const data = await res.json();
        const addr = data?.address ?? {};
        const matched = matchLocation(addr);

        statusText.value = data?.display_name
            ? data.display_name
            : `Titik dipilih: ${coords.value.lat}, ${coords.value.lng}`;

        emit('select', {
            latitude: coords.value.lat,
            longitude: coords.value.lng,
            address: data?.display_name ?? '',
            postalCode: addr.postcode ?? '',
            matchedLocation: matched,
        });
    } catch {
        statusText.value = `Titik dipilih (${coords.value.lat}, ${coords.value.lng}). Lengkapi detail alamat secara manual.`;
        emit('select', {
            latitude: coords.value.lat,
            longitude: coords.value.lng,
            address: '',
            postalCode: '',
            matchedLocation: null,
        });
    } finally {
        isBusy.value = false;
    }
};

const movePin = (lat, lng, shouldReverse = true) => {
    if (!mapInstance || !markerInstance) {
        return;
    }
    markerInstance.setLatLng([lat, lng]);
    mapInstance.setView([lat, lng], Math.max(mapInstance.getZoom(), 15));
    if (shouldReverse) {
        reverseGeocode(lat, lng);
    }
};

const searchLocation = async () => {
    const query = searchInput.value.trim();
    if (!query || isBusy.value) {
        return;
    }

    isBusy.value = true;
    statusText.value = 'Mencari lokasi...';

    try {
        const url = `https://nominatim.openstreetmap.org/search?format=json&countrycodes=id&addressdetails=1&limit=1&q=${encodeURIComponent(query)}`;
        const res = await fetch(url);
        const results = await res.json();
        if (!Array.isArray(results) || results.length === 0) {
            statusText.value = 'Lokasi tidak ditemukan. Coba kata kunci lain atau klik langsung di peta.';
            isBusy.value = false;
            return;
        }

        const hit = results[0];
        const lat = Number(hit.lat);
        const lng = Number(hit.lon);
        movePin(lat, lng, false);
        coords.value = { lat: Number(lat.toFixed(7)), lng: Number(lng.toFixed(7)) };
        statusText.value = hit.display_name ?? statusText.value;

        emit('select', {
            latitude: coords.value.lat,
            longitude: coords.value.lng,
            address: hit.display_name ?? '',
            postalCode: hit.address?.postcode ?? '',
            matchedLocation: matchLocation(hit.address),
        });
    } catch {
        statusText.value = 'Pencarian peta gagal. Silakan klik langsung pada peta.';
    } finally {
        isBusy.value = false;
    }
};

const useMyLocation = () => {
    if (!navigator.geolocation) {
        statusText.value = 'Browser tidak mendukung deteksi lokasi GPS.';
        return;
    }

    isBusy.value = true;
    statusText.value = 'Mendeteksi lokasi Anda...';

    navigator.geolocation.getCurrentPosition(
        (pos) => {
            movePin(pos.coords.latitude, pos.coords.longitude, true);
        },
        () => {
            isBusy.value = false;
            statusText.value = 'Izin lokasi ditolak atau gagal mendeteksi GPS.';
        },
        { enableHighAccuracy: true, timeout: 10000 },
    );
};

onMounted(async () => {
    try {
        const L = await loadLeaflet();
        if (!mapEl.value) {
            return;
        }

        mapInstance = L.map(mapEl.value).setView(
            [props.initialLat, props.initialLng],
            13,
        );

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
            maxZoom: 19,
        }).addTo(mapInstance);

        markerInstance = L.marker([props.initialLat, props.initialLng], {
            draggable: true,
        }).addTo(mapInstance);

        mapInstance.on('click', (e) => {
            movePin(e.latlng.lat, e.latlng.lng, true);
        });

        markerInstance.on('dragend', () => {
            const pos = markerInstance.getLatLng();
            reverseGeocode(pos.lat, pos.lng);
        });

        setTimeout(() => mapInstance?.invalidateSize(), 150);
    } catch {
        statusText.value = 'Peta gagal dimuat. Isi alamat secara manual di bawah.';
    }
});

onBeforeUnmount(() => {
    if (mapInstance) {
        mapInstance.remove();
        mapInstance = null;
    }
});
</script>

<template>
    <div class="space-y-2 rounded-lg border border-gray-200 bg-gray-50 p-3">
        <div class="flex flex-wrap gap-2">
            <input
                v-model="searchInput"
                type="text"
                placeholder="Cari jalan, perumahan, atau kecamatan..."
                @keydown.enter.prevent="searchLocation"
                class="min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
            />
            <button
                type="button"
                :disabled="isBusy"
                @click="searchLocation"
                class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:border-[#005CE6] hover:text-[#005CE6] disabled:opacity-50"
            >
                Cari
            </button>
            <button
                type="button"
                :disabled="isBusy"
                @click="useMyLocation"
                class="rounded-lg bg-[#005CE6] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#004CC2] disabled:opacity-50"
            >
                Lokasi Saya
            </button>
        </div>

        <div
            ref="mapEl"
            class="h-48 w-full overflow-hidden rounded-lg border border-gray-200 bg-gray-200"
        />

        <p class="text-[11px] leading-snug text-gray-500">
            {{ statusText }}
        </p>
    </div>
</template>
