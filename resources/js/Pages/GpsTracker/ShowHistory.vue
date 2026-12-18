
<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const props = defineProps({
    session: {
        type: Object,
        required: true,
    },
});

const mapContainer = ref(null);

let map = null;
let routeLine = null;
let markers = [];

const gpsPoints = computed(() =>
    [...(props.session.gps_points || [])].sort((a, b) =>
        new Date(a.recorded_at) - new Date(b.recorded_at)
    )
);

const distanceKm = computed(() => {
    let total = 0;

    for (let i = 1; i < gpsPoints.value.length; i++) {
        total += calculateDistance(
            gpsPoints.value[i - 1],
            gpsPoints.value[i]
        );
    }

    return (total / 1000).toFixed(3);
});

const averageSpeed = computed(() => {
    if (!gpsPoints.value.length) return '0.0';

    const speeds = gpsPoints.value.map(point =>
        Number(point.speed_mps || 0)
    );

    const average =
        speeds.reduce((sum, speed) => sum + speed, 0) / speeds.length;

    return (average * 3.6).toFixed(1);
});

const duration = computed(() => {
    if (!props.session.started_at) return 'N/A';

    const start = new Date(props.session.started_at);
    const end = props.session.ended_at
        ? new Date(props.session.ended_at)
        : new Date();

    if (Number.isNaN(start.getTime())) return 'N/A';

    const minutes = Math.max(
        0,
        Math.floor((end - start) / 60000)
    );

    if (minutes < 60) return `${minutes} min`;

    return `${Math.floor(minutes / 60)} hr ${minutes % 60} min`;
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

    return earthRadius * 2 *
        Math.atan2(Math.sqrt(value), Math.sqrt(1 - value));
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

    const coordinates = points.map(point => [
        Number(point.lat),
        Number(point.lng),
    ]);

    routeLine = L.polyline(coordinates, {
        color: '#16a34a',
        weight: 5,
        opacity: 0.8,
    }).addTo(map);

    points.forEach((point, index) => {
        const position = [
            Number(point.lat),
            Number(point.lng),
        ];

        const isStart = index === 0;
        const isEnd = index === points.length - 1;

        const marker = L.circleMarker(position, {
            radius: isStart || isEnd ? 8 : 5,
            color: '#ffffff',
            weight: 2,
            fillColor: isStart
                ? '#16a34a'
                : isEnd
                    ? '#dc2626'
                    : '#2563eb',
            fillOpacity: 1,
        }).addTo(map);

        const label = isStart
            ? 'Starting point'
            : isEnd
                ? 'Latest point'
                : `GPS Point ${index + 1}`;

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
        map.fitBounds(routeLine.getBounds(), {
            padding: [30, 30],
        });
    }

    setTimeout(() => map?.invalidateSize(), 200);
}

onMounted(() => {
    initializeMap();
});

onUnmounted(() => {
    if (map) {
        map.remove();
        map = null;
    }

    markers = [];
});
</script>

<template>
    <div class="min-h-screen bg-gray-50 p-4 sm:p-6">
        <div class="mx-auto max-w-7xl space-y-6">

            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">
                        Journey Details
                    </h1>

                    <p class="mt-1 text-sm text-gray-500">
                        GPS journey #{{ session.id }}
                    </p>
                </div>

                <Link
                    :href="route('gps-history.index')"
                    class="rounded-lg border border-green-600 px-5 py-2.5 text-sm font-semibold text-green-700 hover:bg-green-50"
                >
                    Back to History
                </Link>
            </div>

            <!-- Patient Information -->
            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <h2 class="font-bold text-gray-900">
                    Patient Information
                </h2>

                <div class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-xs text-gray-500">Patient Name</p>

                        <p class="mt-1 font-semibold text-gray-800">
                            {{ session.patient?.name || 'Unknown patient' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Patient Code</p>

                        <p class="mt-1 font-semibold text-gray-800">
                            {{ session.patient?.code || 'N/A' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Journey Status</p>

                        <span
                            :class="session.ended_at
                                ? 'bg-green-100 text-green-700'
                                : 'bg-blue-100 text-blue-700'"
                            class="mt-1 inline-block rounded-full px-3 py-1 text-xs font-semibold"
                        >
                            {{ session.ended_at ? 'Completed' : 'Active' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Journey Statistics -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Distance Recorded</p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ distanceKm }}
                        <span class="text-sm text-gray-400">km</span>
                    </p>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">GPS Points</p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ gpsPoints.length }}
                    </p>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Journey Duration</p>

                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        {{ duration }}
                    </p>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Average Speed</p>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ averageSpeed }}
                        <span class="text-sm text-gray-400">km/h</span>
                    </p>
                </div>
            </div>

            <!-- Journey Timeline -->
            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <h2 class="font-bold text-gray-900">
                    Journey Timeline
                </h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs text-gray-500">Started At</p>

                        <p class="mt-1 text-sm font-semibold text-gray-800">
                            {{ formatDate(session.started_at) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Ended At</p>

                        <p class="mt-1 text-sm font-semibold text-gray-800">
                            {{ session.ended_at
                                ? formatDate(session.ended_at)
                                : 'Journey is still active' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Map -->
            <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
                <div class="border-b p-5">
                    <h2 class="font-bold text-gray-900">
                        Recorded Route
                    </h2>

                    <p class="mt-1 text-xs text-gray-500">
                        Map showing the GPS coordinates saved for this journey.
                    </p>
                </div>

                <div
                    ref="mapContainer"
                    class="z-0 h-[450px] w-full"
                ></div>

                <div class="border-t p-4">
                    <div class="flex flex-wrap gap-5 text-xs text-gray-600">
                        <span>
                            <span class="mr-1 inline-block h-3 w-3 rounded-full bg-green-600"></span>
                            Starting point
                        </span>

                        <span>
                            <span class="mr-1 inline-block h-3 w-3 rounded-full bg-blue-600"></span>
                            Recorded points
                        </span>

                        <span>
                            <span class="mr-1 inline-block h-3 w-3 rounded-full bg-red-600"></span>
                            Latest point
                        </span>
                    </div>
                </div>
            </div>

            <!-- GPS Coordinate Table -->
            <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
                <div class="border-b p-5">
                    <h2 class="font-bold text-gray-900">
                        GPS Coordinate Records
                    </h2>

                    <p class="mt-1 text-xs text-gray-500">
                        All locations recorded during this journey.
                    </p>
                </div>

                <div v-if="gpsPoints.length" class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-5 py-4">#</th>
                                <th class="px-5 py-4">Latitude</th>
                                <th class="px-5 py-4">Longitude</th>
                                <th class="px-5 py-4">Speed</th>
                                <th class="px-5 py-4">Recorded At</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y">
                            <tr
                                v-for="(point, index) in gpsPoints"
                                :key="point.id || index"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-5 py-4">
                                    {{ index + 1 }}
                                </td>

                                <td class="px-5 py-4 font-mono">
                                    {{ Number(point.lat).toFixed(7) }}
                                </td>

                                <td class="px-5 py-4 font-mono">
                                    {{ Number(point.lng).toFixed(7) }}
                                </td>

                                <td class="px-5 py-4">
                                    {{ point.speed_mps ?? 0 }} m/s
                                </td>

                                <td class="px-5 py-4 text-gray-600">
                                    {{ formatDate(point.recorded_at) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="p-10 text-center text-sm text-gray-500">
                    No GPS coordinates have been recorded for this journey.
                </div>
            </div>

        </div>
    </div>
</template>
