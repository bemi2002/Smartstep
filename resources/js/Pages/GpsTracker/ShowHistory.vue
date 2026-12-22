<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const props = defineProps({
    session: { type: Object, required: true },
});

const mapContainer = ref(null);

let map = null;
let routeLine = null;
let markers = [];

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

const gpsPoints = computed(() =>
    [...(props.session.gps_points || [])].sort((a, b) =>
        new Date(a.recorded_at) - new Date(b.recorded_at)
    )
);

const distanceKm = computed(() => {
    let total = 0;
    for (let i = 1; i < gpsPoints.value.length; i++) {
        total += calculateDistance(gpsPoints.value[i - 1], gpsPoints.value[i]);
    }
    return (total / 1000).toFixed(3);
});

const averageSpeed = computed(() => {
    if (!gpsPoints.value.length) return '0.0';
    const speeds = gpsPoints.value.map(point => Number(point.speed_mps || 0));
    const average = speeds.reduce((sum, speed) => sum + speed, 0) / speeds.length;
    return (average * 3.6).toFixed(1);
});

const duration = computed(() => {
    if (!props.session.started_at) return 'N/A';
    const start = new Date(props.session.started_at);
    const end = props.session.ended_at ? new Date(props.session.ended_at) : new Date();
    if (Number.isNaN(start.getTime())) return 'N/A';

    const totalSeconds = Math.max(0, Math.floor((end - start) / 1000));
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;

    if (hours > 0) return `${hours} hr ${minutes} min ${seconds} sec`;
    if (minutes > 0) return `${minutes} min ${seconds} sec`;
    return `${seconds} sec`;
});

function calculateDistance(a, b) {
    const earthRadius = 6371000;
    const toRadians = degrees => degrees * Math.PI / 180;
    const lat1 = toRadians(Number(a.lat));
    const lat2 = toRadians(Number(b.lat));
    const deltaLat = toRadians(Number(b.lat) - Number(a.lat));
    const deltaLng = toRadians(Number(b.lng) - Number(a.lng));
    const value =
        Math.sin(deltaLat / 2) ** 2 +
        Math.cos(lat1) * Math.cos(lat2) *
        Math.sin(deltaLng / 2) ** 2;
    return earthRadius * 2 * Math.atan2(Math.sqrt(value), Math.sqrt(1 - value));
}

function formatDate(date) {
    if (!date) return 'Not available';
    const parsed = new Date(date);
    if (Number.isNaN(parsed.getTime())) return 'Not available';
    return parsed.toLocaleString();
}

function initializeMap() {
    if (!mapContainer.value || map) return;

    const points = gpsPoints.value;
    const firstPoint = points[0];
    const center = firstPoint
        ? [Number(firstPoint.lat), Number(firstPoint.lng)]
        : [9.0192, 38.7525];

    map = L.map(mapContainer.value).setView(center, 16);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(map);

    if (!points.length) {
        setTimeout(() => map?.invalidateSize(), 200);
        return;
    }

    const coordinates = points.map(point => [Number(point.lat), Number(point.lng)]);

    routeLine = L.polyline(coordinates, {
        color: isDark.value ? '#1B9AF7' : '#16a34a',
        weight: 5,
        opacity: 0.85,
    }).addTo(map);

    points.forEach((point, index) => {
        const position = [Number(point.lat), Number(point.lng)];
        const isStart = index === 0;
        const isEnd = index === points.length - 1;

        const marker = L.circleMarker(position, {
            radius: isStart || isEnd ? 8 : 5,
            color: '#ffffff',
            weight: 2,
            fillColor: isStart
                ? (isDark.value ? '#38BDF8' : '#16a34a')
                : isEnd
                    ? '#dc2626'
                    : (isDark.value ? '#1B9AF7' : '#2563eb'),
            fillOpacity: 1,
        }).addTo(map);

        const label = isStart ? 'Starting point' : isEnd ? 'Latest point' : `GPS Point ${index + 1}`;
        marker.bindPopup(`
            <strong>${label}</strong>
            <br>
            ${formatDate(point.recorded_at)}
            <br>
            ${position[0].toFixed(6)}, ${position[1].toFixed(6)}
        `);
        markers.push(marker);
    });

    if (coordinates.length > 1) {
        map.fitBounds(routeLine.getBounds(), { padding: [30, 30] });
    }
    setTimeout(() => map?.invalidateSize(), 200);
}

onMounted(() => { initializeMap(); });
onUnmounted(() => {
    if (map) { map.remove(); map = null; }
    markers = [];
});
</script>

<template>
    <Head :title="`Journey #${session.id}`" />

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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Journey Details</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">Journey #{{ session.id }}</h2>
                    <p class="mt-1 text-sm text-sky-100/90">Recorded GPS route and telemetry summary.</p>
                </div>

                <Link
                    :href="route('gps-history.index')"
                    class="inline-flex items-center justify-center rounded-xl bg-white/15 border border-white/30 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white hover:bg-white/25 transition"
                >
                    Back to History
                </Link>
            </div>

            <!-- Customer Info -->
            <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <h3 :class="['text-lg font-bold mb-4', isDark ? 'text-white' : 'text-[#0D47A1]']">Customer Information</h3>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Customer Name</p>
                        <p class="mt-1 text-sm font-bold" :class="isDark ? 'text-white' : 'text-slate-900'">{{ session.patient?.name || 'Unknown customer' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Customer Code</p>
                        <p class="mt-1 text-sm font-bold text-sky-400">{{ session.patient?.code || 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Journey Status</p>
                        <span
                            class="mt-1 inline-block rounded-full px-2.5 py-1 text-xs font-bold border"
                            :class="session.ended_at
                                ? (isDark ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-green-100 text-green-700 border-green-200')
                                : (isDark ? 'bg-sky-500/20 text-sky-300 border-sky-400/40' : 'bg-blue-100 text-blue-700 border-blue-200')"
                        >
                            {{ session.ended_at ? 'Completed' : 'Active' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Statistics -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Distance Recorded</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">
                        {{ distanceKm }} <span class="text-sm font-normal">km</span>
                    </p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">GPS Points</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ gpsPoints.length }}</p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Journey Duration</p>
                    <p class="mt-2 text-xl font-extrabold" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ duration }}</p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Average Speed</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">
                        {{ averageSpeed }} <span class="text-sm font-normal">km/h</span>
                    </p>
                </div>
            </div>

            <!-- Journey Timeline -->
            <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <h3 :class="['text-lg font-bold mb-4', isDark ? 'text-white' : 'text-[#0D47A1]']">Journey Timeline</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Started At</p>
                        <p class="mt-1 text-sm font-semibold" :class="isDark ? 'text-sky-100' : 'text-slate-800'">{{ formatDate(session.started_at) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Ended At</p>
                        <p class="mt-1 text-sm font-semibold" :class="isDark ? 'text-sky-100' : 'text-slate-800'">
                            {{ session.ended_at ? formatDate(session.ended_at) : 'Journey is still active' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Map -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['border-b p-5', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Recorded Route</h3>
                    <p class="mt-0.5 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        Map showing the GPS coordinates saved for this journey.
                    </p>
                </div>

                <div ref="mapContainer" class="z-0 h-[450px] w-full"></div>

                <div :class="['border-t p-4', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <div class="flex flex-wrap gap-5 text-xs" :class="isDark ? 'text-sky-200/80' : 'text-slate-600'">
                        <span><span class="mr-1.5 inline-block h-3 w-3 rounded-full bg-sky-400"></span>Starting point</span>
                        <span><span class="mr-1.5 inline-block h-3 w-3 rounded-full bg-blue-500"></span>Recorded points</span>
                        <span><span class="mr-1.5 inline-block h-3 w-3 rounded-full bg-red-500"></span>Latest point</span>
                    </div>
                </div>
            </div>

            <!-- GPS Coordinate Table -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['border-b p-5', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">GPS Coordinate Records</h3>
                    <p class="mt-0.5 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        All locations recorded during this journey.
                    </p>
                </div>

                <div v-if="gpsPoints.length" class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead :class="isDark ? 'bg-[#0A2540] text-sky-300' : 'bg-sky-50 text-[#0D47A1]'">
                            <tr>
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider">#</th>
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider">Latitude</th>
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider">Longitude</th>
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider">Speed</th>
                                <th class="px-5 py-3.5 text-[11px] font-bold uppercase tracking-wider">Recorded At</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                            <tr v-for="(point, index) in gpsPoints" :key="point.id || index" :class="isDark ? 'hover:bg-[#0D47A1]/40' : 'hover:bg-sky-50/70'">
                                <td class="px-5 py-3.5 font-semibold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ index + 1 }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs" :class="isDark ? 'text-sky-100' : 'text-slate-800'">{{ Number(point.lat).toFixed(7) }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs" :class="isDark ? 'text-sky-100' : 'text-slate-800'">{{ Number(point.lng).toFixed(7) }}</td>
                                <td class="px-5 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ point.speed_mps ?? 0 }} m/s</td>
                                <td class="px-5 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ formatDate(point.recorded_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="p-10 text-center text-sm" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                    No GPS coordinates have been recorded for this journey.
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>