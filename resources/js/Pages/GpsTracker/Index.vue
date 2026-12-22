<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import axios from 'axios';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const props = defineProps({
    patients: { type: Array, default: () => [] },
    devices: { type: Array, default: () => [] },
    activeSessions: { type: Array, default: () => [] },
    tracking: { type: Boolean, default: false },
});

const mapContainer = ref(null);
const selectedPatient = ref('');
const selectedDevice = ref('');

const isSaving = ref(false);
const activeSessionId = ref(null);
const errorMessage = ref('');
const successMessage = ref('');

const getInitialTheme = () => {
    if (typeof window === 'undefined') return 'dark';
    return localStorage.getItem('smartstep_theme') === 'light' ? 'light' : 'dark';
};
const theme = ref(getInitialTheme());
const syncTheme = () => { theme.value = getInitialTheme(); };

onMounted(() => {
    syncTheme();
    window.addEventListener('smartstep-theme-changed', syncTheme);
});
onUnmounted(() => {
    window.removeEventListener('smartstep-theme-changed', syncTheme);
});
const isDark = computed(() => theme.value === 'dark');

// Real points
const points = ref([]);
const lastGpsAt = ref(null);
const startedAt = ref(null);
const elapsedSeconds = ref(0);
let elapsedTimer = null;
let pollTimer = null;
const POLL_MS = 2000;

const currentPoint = computed(() => points.value[points.value.length - 1] ?? null);

const selectedPatientData = computed(() =>
    props.patients.find(p => String(p.id) === String(selectedPatient.value))
);

const availableDevices = computed(() =>
    props.devices.filter(d =>
        !d.patient_id || String(d.patient_id) === String(selectedPatient.value)
    )
);

const speedKmh = computed(() => {
    const s = currentPoint.value?.speed ?? 0;
    return (Number(s) * 3.6).toFixed(1);
});

const distanceMeters = computed(() => {
    let total = 0;
    for (let i = 1; i < points.value.length; i++) {
        total += calculateDistance(points.value[i - 1], points.value[i]);
    }
    return total;
});

const distanceKm = computed(() => (distanceMeters.value / 1000).toFixed(3));

const gpsAccuracy = computed(() => currentPoint.value?.hdop ?? '-');

const coordinates = computed(() =>
    currentPoint.value
        ? `${Number(currentPoint.value.lat).toFixed(6)}, ${Number(currentPoint.value.lng).toFixed(6)}`
        : '—'
);

const formattedElapsed = computed(() => {
    const total = elapsedSeconds.value;
    const hrs = Math.floor(total / 3600);
    const mins = Math.floor((total % 3600) / 60);
    const secs = total % 60;
    const pad = (n) => String(n).padStart(2, '0');
    return `${pad(hrs)}:${pad(mins)}:${pad(secs)}`;
});

const trackingStatus = computed(() => {
    if (isSaving.value) return 'Starting journey...';
    if (activeSessionId.value) return 'Tracking active';
    return 'Not tracking';
});

const formattedLastGpsAt = computed(() => {
    if (!lastGpsAt.value) return 'Waiting for first GPS update...';
    const d = new Date(lastGpsAt.value);
    return Number.isNaN(d.getTime()) ? String(lastGpsAt.value) : d.toLocaleString();
});

function calculateDistance(a, b) {
    const earthRadius = 6371000;
    const toRadians = (deg) => deg * Math.PI / 180;
    const lat1 = toRadians(Number(a.lat));
    const lat2 = toRadians(Number(b.lat));
    const dLat = toRadians(Number(b.lat) - Number(a.lat));
    const dLng = toRadians(Number(b.lng) - Number(a.lng));
    const x = Math.sin(dLat / 2) ** 2 + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) ** 2;
    return earthRadius * 2 * Math.atan2(Math.sqrt(x), Math.sqrt(1 - x));
}

// ===== Map =====
let map = null;
let marker = null;
let routeLine = null;

function initMap() {
    const defaultCenter = [9.0192, 38.7525];
    map = L.map(mapContainer.value).setView(defaultCenter, 15);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(map);

    marker = L.circleMarker(defaultCenter, {
        radius: 9,
        color: '#ffffff',
        weight: 3,
        fillColor: isDark.value ? '#38BDF8' : '#16a34a',
        fillOpacity: 1,
    }).addTo(map);
    marker.bindPopup('Smart Step shoe');

    routeLine = L.polyline([], {
        color: isDark.value ? '#1B9AF7' : '#16a34a',
        weight: 5,
        opacity: 0.85,
    }).addTo(map);

    setTimeout(() => map?.invalidateSize(), 200);
}

function updateMap() {
    if (!map || !marker || !routeLine) return;
    if (!points.value.length) return;

    const coords = points.value.map(p => [Number(p.lat), Number(p.lng)]);
    const last = coords[coords.length - 1];

    marker.setLatLng(last);
    routeLine.setLatLngs(coords);
    map.panTo(last);
}

function startElapsedTimer(initialStartedAt = null) {
    stopElapsedTimer();
    if (initialStartedAt) startedAt.value = new Date(initialStartedAt);
    else if (!startedAt.value) startedAt.value = new Date();

    const tick = () => {
        if (!startedAt.value) return;
        elapsedSeconds.value = Math.max(0, Math.floor((Date.now() - startedAt.value.getTime()) / 1000));
    };
    tick();
    elapsedTimer = setInterval(tick, 1000);
}

function stopElapsedTimer() {
    if (elapsedTimer) { clearInterval(elapsedTimer); elapsedTimer = null; }
}

function pauseTimerOnly() {
    stopElapsedTimer();
}

// ===== Polling =====
async function pollLatest() {
    try {
        const { data } = await axios.get(route('gps-tracker.latest'), {
            params: activeSessionId.value ? { session_id: activeSessionId.value } : {},
        });

        if (!data.active) {
            // Session ended
            if (activeSessionId.value) {
                activeSessionId.value = null;
                pauseTimerOnly();
                successMessage.value = 'GPS journey completed.';
            }
            return;
        }

        activeSessionId.value = data.session.id;
        points.value = data.points || [];
        lastGpsAt.value = data.last_gps_at;
        startedAt.value = data.session.started_at;
        if (!elapsedTimer) startElapsedTimer(data.session.started_at);

        updateMap();
    } catch (error) {
        // ignore transient poll errors
    }
}

function restoreActiveSession(session) {
    if (!session) return;
    activeSessionId.value = session.id;
    selectedPatient.value = String(session.patient_id);
    points.value = session.gps_points || [];
    lastGpsAt.value = session.last_gps_at;
    startedAt.value = session.started_at;
    startElapsedTimer(session.started_at);
    updateMap();
}

watch(selectedPatient, (newPatient) => {
    if (!newPatient || activeSessionId.value) return;

    const session = props.activeSessions.find(s =>
        String(s.patient_id) === String(newPatient)
    );

    if (session) {
        restoreActiveSession(session);
        successMessage.value = 'An unfinished GPS journey was restored.';
    }
});

// ===== Start / Stop =====
async function startTracking() {
    errorMessage.value = '';
    successMessage.value = '';

    if (!selectedPatient.value) {
        errorMessage.value = 'Please select a customer first.';
        return;
    }

    if (!selectedPatientData.value?.has_consent) {
        errorMessage.value = 'Current customer consent is required before tracking.';
        return;
    }

    if (isSaving.value || activeSessionId.value) return;

    isSaving.value = true;

    try {
        const response = await axios.post(route('gps-tracker.start'), {
            patient_id: selectedPatient.value,
            device_id: selectedDevice.value || null,
        });

        if (!response.data?.session_id) {
            throw new Error('The server did not return a journey ID.');
        }

        activeSessionId.value = response.data.session_id;
        elapsedSeconds.value = 0;
        startElapsedTimer(response.data.started_at || new Date());
        points.value = [];
        lastGpsAt.value = null;

        successMessage.value = 'GPS journey started. Waiting for shoe GPS points...';
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ||
            error.response?.data?.errors?.patient_id?.[0] ||
            response?.data?.errors?.device_id?.[0] ||
            error.message ||
            'Could not start the GPS journey.';
    } finally {
        isSaving.value = false;
    }
}

async function stopTracking() {
    if (!activeSessionId.value || isSaving.value) return;

    isSaving.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        await axios.post(route('gps-tracker.stop', activeSessionId.value));

        activeSessionId.value = null;
        pauseTimerOnly();
        startedAt.value = null;
        successMessage.value = 'GPS journey completed successfully.';
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ||
            error.message ||
            'Could not stop the GPS journey. Please try again.';
    } finally {
        isSaving.value = false;
    }
}

onMounted(() => {
    initMap();
    if (props.activeSessions.length >= 1) {
        restoreActiveSession(props.activeSessions[0]);
    }
    pollTimer = setInterval(pollLatest, POLL_MS);
});

onUnmounted(() => {
    if (pollTimer) clearInterval(pollTimer);
    stopElapsedTimer();
    if (map) { map.remove(); map = null; }
});
</script>

<template>
    <Head title="GPS Tracker" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-7xl space-y-6 pb-10">
            <!-- Header Banner -->
            <div
                :class="[
                    'rounded-2xl border p-6 shadow-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4',
                    isDark
                        ? 'bg-gradient-to-r from-[#0A2540] via-[#0D47A1] to-[#1B9AF7] border-[#38BDF8]/40'
                        : 'bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8] border-white/50 text-white'
                ]"
            >
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Live Telemetry</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">GPS Tracker</h2>
                    <p class="mt-1 text-sm text-sky-100/90">Real GPS tracking from the smart shoe.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <Link
                        :href="route('gps-history.index')"
                        class="inline-flex items-center justify-center rounded-xl bg-white/15 border border-white/30 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white hover:bg-white/25 transition"
                    >
                        Location History
                    </Link>
                    <span class="rounded-full bg-white/20 border border-white/40 px-4 py-2 text-xs font-bold uppercase tracking-wider text-white">
                        {{ trackingStatus }}
                    </span>
                </div>
            </div>

            <!-- Journey Setup -->
            <div :class="['rounded-2xl border p-6 shadow-xl', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <h3 :class="['text-lg font-bold mb-4', isDark ? 'text-white' : 'text-[#0D47A1]']">Journey Setup</h3>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-xs font-bold uppercase tracking-wider" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">
                            Select Customer
                        </label>
                        <select
                            v-model="selectedPatient"
                            :disabled="!!activeSessionId || isSaving"
                            :class="['w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400' : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]']"
                        >
                            <option value="">Choose a customer</option>
                            <option v-for="p in patients" :key="p.id" :value="String(p.id)">
                                {{ p.name }} ({{ p.code }})
                            </option>
                        </select>
                        <p v-if="selectedPatientData" class="mt-2 text-xs font-semibold" :class="selectedPatientData.has_consent ? 'text-emerald-400' : 'text-red-400'">
                            {{ selectedPatientData.has_consent ? 'Consent verified' : 'Current consent required' }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-bold uppercase tracking-wider" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">
                            Select GPS Device
                        </label>
                        <select
                            v-model="selectedDevice"
                            :disabled="!!activeSessionId || isSaving"
                            :class="['w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400' : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]']"
                        >
                            <option value="">No physical device (manual test)</option>
                            <option v-for="d in availableDevices" :key="d.id" :value="String(d.id)">
                                {{ d.serial }} - {{ d.side }}
                            </option>
                        </select>
                    </div>
                </div>

                <p class="mt-4 text-xs" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">
                    Customer consent is required before recording a location journey.
                </p>
            </div>

            <!-- Messages -->
            <div v-if="errorMessage" class="rounded-xl border border-red-400/40 bg-red-500/15 p-4 text-sm text-red-300">{{ errorMessage }}</div>
            <div v-if="successMessage" class="rounded-xl border border-emerald-400/40 bg-emerald-500/15 p-4 text-sm text-emerald-300">{{ successMessage }}</div>

            <!-- Statistics -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Duration</p>
                    <p class="mt-2 text-2xl font-extrabold font-mono" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ formattedElapsed }}</p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Current speed</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ speedKmh }} <span class="text-sm font-normal">km/h</span></p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Distance travelled</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ distanceKm }} <span class="text-sm font-normal">km</span></p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">GPS accuracy (HDOP)</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ gpsAccuracy }}</p>
                </div>
            </div>

            <!-- Map -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['flex flex-wrap items-center justify-between gap-3 border-b p-5', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <div>
                        <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Live Location</h3>
                        <p class="mt-0.5 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                            Real GPS coordinates sent by the shoe (every 2s poll)
                        </p>
                    </div>
                    <span class="rounded-full bg-emerald-500/20 border border-emerald-400/40 px-3 py-1 text-xs font-bold text-emerald-300">
                        {{ points.length }} POINTS
                    </span>
                </div>

                <div ref="mapContainer" class="z-0 h-[450px] w-full"></div>

                <div :class="['border-t p-4 flex flex-wrap items-center justify-between gap-3', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Current coordinates</p>
                        <p class="mt-1 font-mono text-sm font-bold" :class="isDark ? 'text-sky-100' : 'text-slate-800'">{{ coordinates }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Last GPS update</p>
                        <p class="mt-1 text-sm font-semibold" :class="isDark ? 'text-sky-100' : 'text-slate-800'">{{ formattedLastGpsAt }}</p>
                    </div>
                </div>
            </div>

            <!-- Controls -->
            <div :class="['rounded-2xl border p-6 shadow-xl', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Tracking Controls</h3>
                <div class="mt-4 flex flex-wrap gap-3">
                    <button
                        @click="startTracking"
                        :disabled="!!activeSessionId || isSaving"
                        class="rounded-xl bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8] px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-lg hover:brightness-110 disabled:opacity-40 disabled:cursor-not-allowed transition"
                    >
                        Start GPS Session
                    </button>
                    <button
                        @click="stopTracking"
                        :disabled="!activeSessionId || isSaving"
                        class="rounded-xl bg-red-600 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-red-500 disabled:opacity-40 disabled:cursor-not-allowed transition"
                    >
                        {{ isSaving ? 'Please wait...' : 'Stop GPS Session' }}
                    </button>
                </div>
                <p class="mt-4 text-xs" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">
                    The ESP32 sends real GPS points to <code>POST /api/v1/device/gps</code>. The map updates automatically every 2 seconds.
                </p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>