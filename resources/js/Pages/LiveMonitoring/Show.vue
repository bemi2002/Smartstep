<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    session: { type: Object, required: true },
    latestTelemetry: { type: Object, default: null },
    gaitEvents: { type: Array, default: () => [] },
    devices: { type: Array, default: () => [] },
});

const getInitialTheme = () => {
    if (typeof window === 'undefined') return 'dark';
    return localStorage.getItem('smartstep_theme') === 'light' ? 'light' : 'dark';
};
const theme = ref(getInitialTheme());
const syncTheme = () => { theme.value = getInitialTheme(); };

const isDark = computed(() => theme.value === 'dark');

const formatEventTime = (value) => {
    if (!value) return 'Unknown time';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? value : date.toLocaleTimeString();
};

const formatDateTime = (value) => {
    if (!value) return 'Never';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? value : date.toLocaleString();
};

// Live data state (initialized from props, updated via polling)
const telemetry = ref(props.latestTelemetry);
const events = ref(props.gaitEvents ?? []);
const deviceList = ref(props.devices ?? []);
const lastPollAt = ref(new Date());
const pollingError = ref('');
const sessionEndedAt = ref(props.session.ended_at ?? null);

const pollTimer = ref(null);
const POLL_MS = 2000;

const pollLatest = async () => {
    try {
        const { data } = await axios.get(route('live-monitoring.latest', props.session.id));
        telemetry.value = data.latest_telemetry;
        events.value = data.events ?? [];
        deviceList.value = data.devices ?? [];
        sessionEndedAt.value = data.session_ended_at;
        lastPollAt.value = new Date();
        pollingError.value = '';
    } catch (error) {
        pollingError.value =
            error.response?.data?.message || 'Unable to refresh live data.';
    }
};

onMounted(() => {
    syncTheme();
    window.addEventListener('smartstep-theme-changed', syncTheme);

    // Initial poll after mount, then every 2s
    pollLatest();
    pollTimer.value = setInterval(pollLatest, POLL_MS);
});

onUnmounted(() => {
    window.removeEventListener('smartstep-theme-changed', syncTheme);
    if (pollTimer.value) clearInterval(pollTimer.value);
});

// ===== Derived readings from latest telemetry =====
const readings = computed(() => {
    const t = telemetry.value || {};
    const left = t.skin_temp_left_c ?? t.skin_temp_c ?? null;
    const right = t.skin_temp_right_c ?? null;
    const tempDiff =
        left !== null && right !== null
            ? Number((Number(left) - Number(right)).toFixed(2))
            : null;

    return {
        heel: Number(t.fsr_heel ?? 0),
        bigToe: Number(t.fsr_toe ?? 0),
        met1: Number(t.fsr_met1 ?? 0),
        met5: Number(t.fsr_met5 ?? 0),
        heartRate: t.hr ?? null,
        tempLeft: left,
        tempRight: right,
        tempDiff,
        ax: t.ax ?? 0,
        ay: t.ay ?? 0,
        az: t.az ?? 0,
        gx: t.gx ?? 0,
        gy: t.gy ?? 0,
        gz: t.gz ?? 0,
        battery: t.battery_pct ?? 0,
        recordedAt: t.recorded_at ?? null,
    };
});

const pressureSensors = computed(() => [
    { name: 'Heel', value: readings.value.heel },
    { name: 'Big Toe', value: readings.value.bigToe },
    { name: '1st Metatarsal', value: readings.value.met1 },
    { name: '5th Metatarsal', value: readings.value.met5 },
]);

// ===== Derived events =====
const normalizedEvents = computed(() =>
    (events.value || []).map(event => ({
        id: event.id,
        type: event.type,
        time: formatEventTime(event.started_at),
        payload: event.payload ?? {},
        duration_ms: event.duration_ms,
    }))
);

const suspectedFallCount = computed(() =>
    normalizedEvents.value.filter(e => e.type === 'suspected_fall').length
);

const fogEvents = computed(() =>
    normalizedEvents.value.filter(
        e => e.type === 'fog' && Number.isFinite(Number(e.duration_ms)) && e.duration_ms !== null
    )
);

const stanceEvents = computed(() =>
    normalizedEvents.value.filter(
        e => e.type === 'toe_off' && Number.isFinite(Number(e.duration_ms)) && e.duration_ms !== null
    )
);

const averageFogDuration = computed(() => {
    if (!fogEvents.value.length) return 0;
    const total = fogEvents.value.reduce((sum, e) => sum + Number(e.duration_ms), 0);
    return total / fogEvents.value.length;
});

const longestFogDuration = computed(() => {
    if (!fogEvents.value.length) return 0;
    return Math.max(...fogEvents.value.map(e => Number(e.duration_ms)));
});

const averageStanceDuration = computed(() => {
    if (!stanceEvents.value.length) return 0;
    const total = stanceEvents.value.reduce((sum, e) => sum + Number(e.duration_ms), 0);
    return total / stanceEvents.value.length;
});

const formatDuration = (ms) => {
    if (!Number.isFinite(ms) || ms <= 0) return '0.00 s';
    return `${(ms / 1000).toFixed(2)} s`;
};

// FOG status derived from recent events (last 5 seconds)
const fogDetected = computed(() => {
    const latest = fogEvents.value[0];
    if (!latest) return false;
    const started = latest.started_at ? new Date(latest.started_at).getTime() : 0;
    return Date.now() - started < 5000;
});

// ===== Device online status =====
const anyDeviceOnline = computed(() =>
    deviceList.value.some(d => d.online)
);

const connectionStatus = computed(() => {
    if (sessionEndedAt.value) return 'Session completed';
    return anyDeviceOnline.value ? 'Connected' : 'Waiting for device';
});

const connectionClass = computed(() => {
    if (sessionEndedAt.value) return 'text-slate-400';
    return anyDeviceOnline.value ? 'text-emerald-400' : 'text-amber-400';
});

const batteryDisplay = computed(() => {
    const batt = deviceList.value.find(d => d.battery_pct !== null && d.battery_pct !== undefined)?.battery_pct;
    return batt ?? readings.value.battery ?? 0;
});

const lastTelemetryText = computed(() =>
    readings.value.recordedAt ? formatDateTime(readings.value.recordedAt) : 'Waiting for first reading...'
);
</script>

<template>
    <Head title="Live Gait Monitoring" />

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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Live Gait Telemetry</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">Live Gait Monitoring</h2>
                    <p class="mt-1 text-sm text-sky-100/90">
                        Customer: {{ session.patient?.name ?? 'Unknown Customer' }} · Session #{{ session.id }}
                    </p>
                </div>

                <Link
                    :href="route('live-monitoring.index')"
                    class="inline-flex items-center justify-center rounded-xl bg-white/15 border border-white/30 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white hover:bg-white/25 transition"
                >
                    Back to Monitoring
                </Link>
            </div>

            <!-- Real-Data Notice -->
            <div class="rounded-xl border border-sky-400/40 bg-sky-500/15 p-4">
                <p class="font-bold text-sky-300 text-sm">LIVE DEVICE DATA</p>
                <p class="mt-1 text-xs text-sky-200/90">
                    This page polls real telemetry and gait events from the database every 2 seconds. No data is simulated.
                </p>
            </div>

            <!-- Status Cards -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Connection</p>
                    <p class="mt-2 text-lg font-bold" :class="connectionClass">{{ connectionStatus }}</p>
                    <p class="mt-1 text-[11px]" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">
                        Last update: {{ formatDateTime(lastPollAt) }}
                    </p>
                </div>

                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Session Status</p>
                    <p class="mt-2 text-lg font-bold" :class="sessionEndedAt ? 'text-slate-400' : 'text-emerald-400'">
                        {{ sessionEndedAt ? 'Completed' : 'Active' }}
                    </p>
                    <p class="mt-1 text-[11px]" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">
                        Latest reading: {{ lastTelemetryText }}
                    </p>
                </div>

                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Steps Recorded</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">
                        {{ normalizedEvents.filter(e => e.type === 'step').length }}
                    </p>
                </div>
            </div>

            <!-- Polling Error -->
            <div v-if="pollingError" class="rounded-xl border border-red-400/40 bg-red-500/15 px-4 py-3 text-sm text-red-300">
                {{ pollingError }}
            </div>

            <!-- Connected Devices -->
            <div v-if="deviceList.length" :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <h3 :class="['text-base font-bold mb-3', isDark ? 'text-white' : 'text-[#0D47A1]']">Connected Devices</h3>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div
                        v-for="d in deviceList"
                        :key="d.id"
                        :class="['rounded-xl border p-4 flex items-center justify-between', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']"
                    >
                        <div>
                            <p class="text-sm font-bold" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">
                                {{ d.serial }} <span class="text-xs font-normal opacity-70">({{ d.side }})</span>
                            </p>
                            <p class="text-xs mt-0.5" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                                Last seen: {{ formatDateTime(d.last_seen_at) }}
                            </p>
                        </div>
                        <span
                            class="rounded-full px-2.5 py-1 text-xs font-bold border"
                            :class="d.online
                                ? 'bg-emerald-500/20 text-emerald-300 border-emerald-400/40'
                                : 'bg-amber-500/20 text-amber-300 border-amber-400/40'"
                        >
                            {{ d.online ? 'Online' : 'Offline' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- No telemetry yet -->
            <div v-if="!telemetry" :class="['rounded-2xl border border-dashed p-10 text-center', isDark ? 'border-[#1B4F8A] bg-[#0A2540]/60' : 'border-sky-300 bg-sky-50']">
                <p class="text-sm font-bold" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Waiting for device telemetry</p>
                <p class="mt-1 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                    The page refreshes every 2 seconds. Send a telemetry payload from the ESP32 or tinker to see live data appear.
                </p>
            </div>

            <!-- Foot Pressure Distribution -->
            <div v-if="telemetry" :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <h3 :class="['text-lg font-bold mb-5', isDark ? 'text-white' : 'text-[#0D47A1]']">Foot Pressure Distribution</h3>
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div v-for="sensor in pressureSensors" :key="sensor.name">
                        <div class="mb-2 flex justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-200' : 'text-slate-600'">{{ sensor.name }}</span>
                            <span class="text-sm font-bold text-sky-400">{{ sensor.value }}%</span>
                        </div>
                        <div :class="['h-3 overflow-hidden rounded-full', isDark ? 'bg-[#0A2540]' : 'bg-sky-100']">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8] transition-all duration-300"
                                :style="{ width: Math.min(100, sensor.value) + '%' }"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Vitals -->
            <div v-if="telemetry" class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Heart Rate</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">
                        {{ readings.heartRate ?? '-' }} <span class="text-sm font-normal">BPM</span>
                    </p>
                </div>

                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Foot Temperature</p>
                    <p class="mt-2 text-lg font-bold" :class="isDark ? 'text-sky-100' : 'text-[#0D47A1]'">
                        L: {{ readings.tempLeft ?? '-' }}°C · R: {{ readings.tempRight ?? '-' }}°C
                    </p>
                    <p class="mt-1 text-xs font-bold text-amber-400">
                        Δ {{ readings.tempDiff !== null ? readings.tempDiff + '°C' : '-' }}
                    </p>
                </div>

                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Acceleration Z</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ readings.az }}</p>
                </div>

                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Gyroscope Z</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ readings.gz }}</p>
                </div>
            </div>

            <!-- FOG Monitoring -->
            <div
                :class="[
                    'rounded-2xl border p-6 shadow-lg',
                    fogDetected
                        ? 'border-red-400/50 bg-red-500/15'
                        : (isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300')
                ]"
            >
                <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Freezing of Gait (FOG) Monitoring</h3>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-2xl font-bold" :class="fogDetected ? 'text-red-400' : 'text-emerald-400'">
                            {{ fogDetected ? 'Possible FOG Event' : 'No FOG Event Detected' }}
                        </p>
                        <p class="mt-1 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                            Detection aid only. Not a medical diagnosis.
                        </p>
                    </div>

                    <span
                        class="rounded-full px-4 py-1.5 text-xs font-bold border"
                        :class="fogDetected
                            ? 'bg-red-500/20 text-red-300 border-red-400/40'
                            : 'bg-emerald-500/20 text-emerald-300 border-emerald-400/40'"
                    >
                        {{ fogDetected ? 'Attention' : 'Normal' }}
                    </span>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div :class="['rounded-xl border p-4', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Average FOG Duration</p>
                        <p class="mt-2 text-2xl font-bold" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ formatDuration(averageFogDuration) }}</p>
                    </div>
                    <div :class="['rounded-xl border p-4', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Longest FOG Episode</p>
                        <p class="mt-2 text-2xl font-bold" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ formatDuration(longestFogDuration) }}</p>
                    </div>
                    <div :class="['rounded-xl border p-4', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Recorded FOG Episodes</p>
                        <p class="mt-2 text-2xl font-bold" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ fogEvents.length }}</p>
                    </div>
                </div>
            </div>

            <!-- Gait Events Summary -->
            <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Gait Event Summary</h3>
                        <p class="mt-0.5 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                            Counts and durations from the last 20 events received from the shoe.
                        </p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    <div :class="['rounded-xl border p-3', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Heel Strikes</p>
                        <p class="mt-1 text-2xl font-extrabold" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ normalizedEvents.filter(e => e.type === 'heel_strike').length }}</p>
                    </div>
                    <div :class="['rounded-xl border p-3', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Toe-Offs</p>
                        <p class="mt-1 text-2xl font-extrabold" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ normalizedEvents.filter(e => e.type === 'toe_off').length }}</p>
                    </div>
                    <div :class="['rounded-xl border p-3', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Steps</p>
                        <p class="mt-1 text-2xl font-extrabold" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ normalizedEvents.filter(e => e.type === 'step').length }}</p>
                    </div>
                    <div :class="['rounded-xl border p-3', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">FOG Events</p>
                        <p class="mt-1 text-2xl font-extrabold" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ normalizedEvents.filter(e => e.type === 'fog').length }}</p>
                    </div>
                    <div class="rounded-xl border border-red-400/40 bg-red-500/15 p-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-red-300">Suspected Falls</p>
                        <p class="mt-1 text-2xl font-extrabold text-red-400">{{ suspectedFallCount }}</p>
                    </div>
                </div>

                <!-- Recent Events List -->
                <div class="mt-6">
                    <h4 :class="['font-bold text-sm mb-3', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">Recent Events</h4>
                    <div v-if="normalizedEvents.length" class="space-y-2">
                        <div
                            v-for="(event, index) in normalizedEvents"
                            :key="event.id ?? index"
                            :class="[
                                'flex flex-wrap items-center justify-between gap-2 rounded-xl border p-3',
                                isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200'
                            ]"
                        >
                            <div>
                                <p class="font-bold text-xs" :class="event.type === 'suspected_fall' ? 'text-red-400' : (isDark ? 'text-sky-200' : 'text-[#0D47A1]')">
                                    {{ event.type.replaceAll('_', ' ').toUpperCase() }}
                                </p>
                                <p class="text-[11px]" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">{{ event.time }}</p>
                                <p v-if="event.duration_ms !== null && event.duration_ms !== undefined" class="mt-1 text-xs font-semibold text-sky-400">
                                    {{ event.type === 'fog' ? 'FOG episode duration' : event.type === 'toe_off' ? 'Stance duration' : 'Event duration' }}:
                                    {{ event.duration_ms }} ms ({{ (event.duration_ms / 1000).toFixed(2) }} s)
                                </p>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">
                        Waiting for the first gait event...
                    </p>
                </div>
            </div>

            <!-- Battery -->
            <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div class="flex items-center justify-between mb-3">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Device Battery</h3>
                    <span class="font-extrabold text-emerald-400">{{ Math.round(batteryDisplay) }}%</span>
                </div>
                <div :class="['h-3 overflow-hidden rounded-full', isDark ? 'bg-[#0A2540]' : 'bg-sky-100']">
                    <div
                        class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-sky-400 transition-all"
                        :style="{ width: Math.min(100, batteryDisplay) + '%' }"
                    ></div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>