
<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const props = defineProps({
    patients: { type: Array, default: () => [] },
    devices: { type: Array, default: () => [] },
    routePoints: { type: Array, default: () => [] },
    activeSessions: { type: Array, default: () => [] },
    tracking: { type: Boolean, default: false },
    deviceName: { type: String, default: 'BioStep Smart Shoe' },
    battery: { type: Number, default: 92 },
    accuracy: { type: Number, default: 4.5 },
});

const mapContainer = ref(null);
const selectedPatient = ref('');
const selectedDevice = ref('');
const currentIndex = ref(0);

const isTracking = ref(false);
const isPaused = ref(false);
const isSaving = ref(false);

const activeSessionId = ref(null);
const errorMessage = ref('');
const successMessage = ref('');

const currentPoint = ref(props.routePoints[0] ?? {
    lat: 9.0192,
    lng: 38.7525,
    speed: 0,
    time: '--',
});

const distanceMeters = ref(0);
const gpsAccuracy = ref(props.accuracy);
const batteryLevel = ref(props.battery);

let map = null;
let marker = null;
let routeLine = null;
let timer = null;
let travelledPoints = [];
let movementPromise = null;

const selectedPatientData = computed(() =>
    props.patients.find(patient =>
        String(patient.id) === String(selectedPatient.value)
    )
);

const availableDevices = computed(() =>
    props.devices.filter(device =>
        !device.patient_id ||
        String(device.patient_id) === String(selectedPatient.value)
    )
);

const speedKmh = computed(() =>
    (Number(currentPoint.value.speed || 0) * 3.6).toFixed(1)
);

const distanceKm = computed(() =>
    (distanceMeters.value / 1000).toFixed(3)
);

const coordinates = computed(() =>
    `${Number(currentPoint.value.lat).toFixed(6)}, ${Number(currentPoint.value.lng).toFixed(6)}`
);

const trackingStatus = computed(() => {
    if (isSaving.value) return 'Saving journey...';
    if (isTracking.value) return 'Tracking active';
    if (isPaused.value) return 'Tracking paused';
    if (activeSessionId.value) return 'Journey in progress';
    return 'Not tracking';
});

function calculateDistance(pointA, pointB) {
    const earthRadius = 6371000;
    const toRadians = degrees => degrees * Math.PI / 180;

    const lat1 = toRadians(Number(pointA.lat));
    const lat2 = toRadians(Number(pointB.lat));
    const deltaLat = toRadians(Number(pointB.lat) - Number(pointA.lat));
    const deltaLng = toRadians(Number(pointB.lng) - Number(pointA.lng));

    const a =
        Math.sin(deltaLat / 2) ** 2 +
        Math.cos(lat1) * Math.cos(lat2) *
        Math.sin(deltaLng / 2) ** 2;

    return earthRadius * 2 *
        Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

function updateMap() {
    if (!map || !marker || !routeLine) return;

    const point = currentPoint.value;
    const position = [Number(point.lat), Number(point.lng)];

    marker.setLatLng(position);

    routeLine.setLatLngs(
        travelledPoints.map(point => [
            Number(point.lat),
            Number(point.lng),
        ])
    );

    map.panTo(position);
}

function restoreActiveSession(session) {
    if (!session) return;

    pauseTimerOnly();

    activeSessionId.value = session.id;
    selectedPatient.value = String(session.patient_id);

    const savedPoints = (session.gps_points || []).map(point => ({
        lat: Number(point.lat),
        lng: Number(point.lng),
        speed: Number(point.speed || 0),
        time: point.time || '--',
    }));

    if (savedPoints.length > 0) {
        travelledPoints = savedPoints;

        currentPoint.value = savedPoints[savedPoints.length - 1];

        distanceMeters.value = 0;

        for (let i = 1; i < savedPoints.length; i++) {
            distanceMeters.value += calculateDistance(
                savedPoints[i - 1],
                savedPoints[i]
            );
        }

        const nearestIndex = props.routePoints.findIndex(point =>
            Number(point.lat) === currentPoint.value.lat &&
            Number(point.lng) === currentPoint.value.lng
        );

        currentIndex.value = nearestIndex >= 0 ? nearestIndex : 0;

    } else {
        const firstPoint = props.routePoints[0] ?? {
            lat: 9.0192,
            lng: 38.7525,
            speed: 0,
            time: '--',
        };

        currentPoint.value = firstPoint;
        travelledPoints = [firstPoint];
        currentIndex.value = 0;
        distanceMeters.value = 0;
    }

    isTracking.value = false;
    isPaused.value = true;

    errorMessage.value = '';
    successMessage.value = 'An unfinished GPS journey was restored. Press Resume to continue.';

    updateMap();
}

function findActiveSession(patientId) {
    return props.activeSessions.find(session =>
        String(session.patient_id) === String(patientId)
    );
}

function pauseTimerOnly() {
    if (timer) {
        clearInterval(timer);
        timer = null;
    }

    isTracking.value = false;
}

watch(selectedPatient, (newPatient) => {
    if (!newPatient) {
        if (!activeSessionId.value) {
            isPaused.value = false;
        }
        return;
    }

    if (activeSessionId.value) return;

    const session = findActiveSession(newPatient);

    if (session) {
        restoreActiveSession(session);
    } else {
        isPaused.value = false;
        isTracking.value = false;
        successMessage.value = '';
    }
});

function updateCurrentMapSize() {
    if (map) {
        map.invalidateSize();
    }
}

async function saveLocation() {
    if (!activeSessionId.value) return false;

    try {
        await axios.post(
            route('gps-tracker.location', activeSessionId.value),
            {
                lat: currentPoint.value.lat,
                lng: currentPoint.value.lng,
                speed: currentPoint.value.speed || 0,
                accuracy: gpsAccuracy.value,
            }
        );

        return true;

    } catch (error) {
        pauseTracking();

        errorMessage.value =
            error.response?.data?.message ||
            'Could not save GPS location. Tracking has been paused.';

        return false;
    }
}

async function moveToNextPoint() {
    if (props.routePoints.length < 2 || !activeSessionId.value) return;

    const nextIndex =
        (currentIndex.value + 1) % props.routePoints.length;

    const previous = currentPoint.value;
    const next = props.routePoints[nextIndex];

    if (nextIndex === 0) {
        distanceMeters.value += calculateDistance(
            previous,
            next
        );
        travelledPoints.push(next);
    } else {
        distanceMeters.value += calculateDistance(
            previous,
            next
        );
        travelledPoints.push(next);
    }

    currentIndex.value = nextIndex;
    currentPoint.value = next;

    updateMap();

    await saveLocation();
}

function startSimulation() {
    if (timer || !activeSessionId.value) return;

    if (props.routePoints.length < 2) {
        errorMessage.value = 'Not enough demonstration GPS coordinates.';
        return;
    }

    isTracking.value = true;
    isPaused.value = false;
    errorMessage.value = '';
    successMessage.value = 'GPS tracking is running.';

    timer = setInterval(() => {
        if (movementPromise || !isTracking.value) return;

        movementPromise = moveToNextPoint().finally(() => {
            movementPromise = null;
        });
    }, 3000);
}

function pauseTracking() {
    pauseTimerOnly();

    isPaused.value = !!activeSessionId.value;

    if (activeSessionId.value) {
        successMessage.value = 'GPS tracking paused. Your journey is still active.';
    }
}

async function startTracking() {
    errorMessage.value = '';
    successMessage.value = '';

    if (!selectedPatient.value) {
        errorMessage.value = 'Please select a patient first.';
        return;
    }

    if (!selectedPatientData.value?.has_consent) {
        errorMessage.value =
            'Current patient consent is required before tracking.';
        return;
    }

    if (isSaving.value || activeSessionId.value) return;

    if (props.routePoints.length < 2) {
        errorMessage.value = 'Not enough demonstration GPS coordinates.';
        return;
    }

    isSaving.value = true;

    try {
        const response = await axios.post(
            route('gps-tracker.start'),
            {
                patient_id: selectedPatient.value,
                device_id: selectedDevice.value || null,
            }
        );

        if (!response.data?.session_id) {
            throw new Error('The server did not return a journey ID.');
        }

        activeSessionId.value = response.data.session_id;

        currentIndex.value = 0;
        distanceMeters.value = 0;
        currentPoint.value = props.routePoints[0];
        travelledPoints = [currentPoint.value];

        updateMap();

        const saved = await saveLocation();

        if (!saved) {
            throw new Error(
                errorMessage.value || 'Could not save the first GPS location.'
            );
        }

        successMessage.value = 'GPS journey started successfully.';

        startSimulation();

    } catch (error) {
        if (activeSessionId.value) {
            isTracking.value = false;
            isPaused.value = true;
        }

        errorMessage.value =
            error.response?.data?.message ||
            error.response?.data?.errors?.patient_id?.[0] ||
            error.response?.data?.errors?.device_id?.[0] ||
            error.message ||
            'Could not start the GPS journey.';

    } finally {
        isSaving.value = false;
    }
}

async function stopTracking() {
    if (!activeSessionId.value || isSaving.value) return;

    pauseTimerOnly();

    isSaving.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        if (movementPromise) {
            await movementPromise;
        }

        if (errorMessage.value) {
            throw new Error(errorMessage.value);
        }

        const saved = await saveLocation();

        if (!saved) {
            throw new Error(
                errorMessage.value || 'Could not save the final location.'
            );
        }

        const response = await axios.post(
            route('gps-tracker.stop', activeSessionId.value)
        );

        if (!response.data?.session_id) {
            throw new Error('The server did not confirm journey completion.');
        }

        activeSessionId.value = null;
        isTracking.value = false;
        isPaused.value = false;

        successMessage.value = 'GPS journey completed successfully.';

    } catch (error) {
        isTracking.value = false;
        isPaused.value = true;

        errorMessage.value =
            error.response?.data?.message ||
            error.message ||
            'Could not stop the GPS journey. Please try again.';

    } finally {
        isSaving.value = false;
    }
}

onMounted(() => {
    const firstPoint = currentPoint.value;

    map = L.map(mapContainer.value).setView(
        [Number(firstPoint.lat), Number(firstPoint.lng)],
        16
    );

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19,
        }
    ).addTo(map);

    marker = L.circleMarker(
        [Number(firstPoint.lat), Number(firstPoint.lng)],
        {
            radius: 10,
            color: '#ffffff',
            weight: 3,
            fillColor: '#16a34a',
            fillOpacity: 1,
        }
    ).addTo(map);

    marker.bindPopup('BioStep Smart Shoe');

    routeLine = L.polyline(
        travelledPoints.length
            ? travelledPoints.map(point => [Number(point.lat), Number(point.lng)])
            : [[Number(firstPoint.lat), Number(firstPoint.lng)]],
        {
            color: '#16a34a',
            weight: 5,
            opacity: 0.8,
        }
    ).addTo(map);

    // Restore an existing journey automatically when there is only one.
    if (props.activeSessions.length === 1) {
        restoreActiveSession(props.activeSessions[0]);
    }

    setTimeout(updateCurrentMapSize, 200);
});

onUnmounted(() => {
    pauseTimerOnly();

    if (map) {
        map.remove();
        map = null;
    }
});
</script>

<template>
    <div class="min-h-screen bg-gray-50 p-4 sm:p-6">
        <div class="mx-auto max-w-7xl space-y-6">

            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">GPS Tracker</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Monitor patient location and movement.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Link
                        :href="route('gps-history.index')"
                        class="rounded-lg border border-green-600 px-4 py-2 text-sm font-semibold text-green-700 hover:bg-green-50"
                    >
                        Location History
                    </Link>

                    <span class="rounded-full bg-green-100 px-4 py-2 text-sm font-semibold text-green-700">
                        {{ trackingStatus }}
                    </span>
                </div>
            </div>

            <!-- Patient and Device Selection -->
            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <h2 class="mb-4 font-bold text-gray-900">
                    Journey Setup
                </h2>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-gray-700">
                            Select Patient
                        </label>

                        <select
                            v-model="selectedPatient"
                            :disabled="!!activeSessionId || isSaving"
                            class="w-full rounded-lg border-gray-300"
                        >
                            <option value="">Choose a patient</option>

                            <option
                                v-for="patient in patients"
                                :key="patient.id"
                                :value="String(patient.id)"
                            >
                                {{ patient.name }} ({{ patient.code }})
                            </option>
                        </select>

                        <p
                            v-if="selectedPatientData"
                            class="mt-2 text-xs"
                            :class="selectedPatientData.has_consent ? 'text-green-600' : 'text-red-600'"
                        >
                            {{ selectedPatientData.has_consent
                                ? 'Consent verified'
                                : 'Current consent required' }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-gray-700">
                            Select GPS Device
                        </label>

                        <select
                            v-model="selectedDevice"
                            :disabled="!!activeSessionId || isSaving"
                            class="w-full rounded-lg border-gray-300"
                        >
                            <option value="">Demo GPS (No physical device)</option>

                            <option
                                v-for="device in availableDevices"
                                :key="device.id"
                                :value="String(device.id)"
                            >
                                {{ device.serial }} - {{ device.side }}
                            </option>
                        </select>
                    </div>
                </div>

                <p class="mt-4 text-xs text-gray-400">
                    Patient consent is required before recording a location journey.
                </p>
            </div>

            <!-- Messages -->
            <div
                v-if="errorMessage"
                class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700"
            >
                {{ errorMessage }}
            </div>

            <div
                v-if="successMessage"
                class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700"
            >
                {{ successMessage }}
            </div>

            <!-- Device Information -->
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-400">
                            Connected device
                        </p>

                        <h2 class="mt-1 text-lg font-bold text-gray-800">
                            {{ deviceName }}
                        </h2>

                        <p class="mt-1 text-xs text-gray-500">
                            Simulated GPS device
                        </p>
                    </div>

                    <div class="text-right">
                        <p class="text-sm text-gray-500">Battery level</p>
                        <p class="text-xl font-bold text-green-600">
                            {{ batteryLevel }}%
                        </p>
                    </div>
                </div>
            </div>

            <!-- Statistics -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Current speed</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ speedKmh }}
                        <span class="text-sm text-gray-400">km/h</span>
                    </p>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Distance travelled</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ distanceKm }}
                        <span class="text-sm text-gray-400">km</span>
                    </p>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">GPS accuracy</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ gpsAccuracy }}
                        <span class="text-sm text-gray-400">m</span>
                    </p>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Battery</p>
                    <p class="mt-2 text-3xl font-bold text-green-600">
                        {{ batteryLevel }}%
                    </p>
                </div>
            </div>

            <!-- Map -->
            <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b p-5">
                    <div>
                        <h2 class="font-bold text-gray-900">Live Location</h2>
                        <p class="mt-1 text-xs text-gray-500">
                            Simulated GPS movement around Addis Ababa
                        </p>
                    </div>

                    <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">
                        DEMO MODE
                    </span>
                </div>

                <div ref="mapContainer" class="z-0 h-[450px] w-full"></div>

                <div class="border-t p-4">
                    <p class="text-xs text-gray-500">Current coordinates</p>
                    <p class="mt-1 font-mono text-sm font-semibold text-gray-800">
                        {{ coordinates }}
                    </p>
                </div>
            </div>

            <!-- Controls -->
            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <h2 class="font-bold text-gray-900">Tracking Controls</h2>

                <div class="mt-4 flex flex-wrap gap-3">
                    <button
                        @click="startTracking"
                        :disabled="isTracking || !!activeSessionId || isSaving"
                        class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-700 disabled:opacity-50"
                    >
                        Start Journey
                    </button>

                    <button
                        @click="pauseTracking"
                        :disabled="!isTracking || isSaving"
                        class="rounded-lg bg-yellow-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-yellow-600 disabled:opacity-50"
                    >
                        Pause
                    </button>

                    <button
                        @click="startSimulation"
                        :disabled="!activeSessionId || isTracking || isSaving"
                        class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        Resume
                    </button>

                    <button
                        @click="stopTracking"
                        :disabled="!activeSessionId || isSaving"
                        class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50"
                    >
                        {{ isSaving ? 'Please wait...' : 'Stop Journey' }}
                    </button>
                </div>

                <p class="mt-4 text-xs text-gray-400">
                    Demo mode: simulated coordinates update every three seconds and are saved to the database.
                </p>
            </div>
        </div>
    </div>
</template>
