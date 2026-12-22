<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
} from 'chart.js';

import { Line } from 'vue-chartjs';

ChartJS.register(
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend
);

const props = defineProps({
    session: { type: Object, required: true },
    telemetry: { type: Array, default: () => [] },
    events: { type: Array, default: () => [] },
});

// Theme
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

// Auto-refresh
const lastUpdated = ref(new Date());
const isRefreshing = ref(false);
let refreshInterval = null;

const refreshData = () => {
    if (isRefreshing.value) return;
    isRefreshing.value = true;
    router.reload({
        only: ['session', 'telemetry', 'events'],
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => { lastUpdated.value = new Date(); },
        onFinish: () => { isRefreshing.value = false; },
    });
};

const lastUpdatedText = computed(() => lastUpdated.value.toLocaleTimeString());

onMounted(() => {
    refreshInterval = setInterval(refreshData, 5000);
});

onUnmounted(() => {
    if (refreshInterval) clearInterval(refreshInterval);
});

// ========== PAGINATION: 20 per page for Telemetry and Events ==========
const PAGE_SIZE = 20;

const telemetryPage = ref(1);
const eventsPage = ref(1);

const totalTelemetryPages = computed(() =>
    Math.max(1, Math.ceil(props.telemetry.length / PAGE_SIZE))
);

const paginatedTelemetry = computed(() => {
    const start = (telemetryPage.value - 1) * PAGE_SIZE;
    return props.telemetry.slice(start, start + PAGE_SIZE);
});

const telemetryRangeStart = computed(() =>
    props.telemetry.length ? (telemetryPage.value - 1) * PAGE_SIZE + 1 : 0
);
const telemetryRangeEnd = computed(() =>
    Math.min(telemetryPage.value * PAGE_SIZE, props.telemetry.length)
);

const totalEventPages = computed(() =>
    Math.max(1, Math.ceil(props.events.length / PAGE_SIZE))
);

const paginatedEvents = computed(() => {
    const start = (eventsPage.value - 1) * PAGE_SIZE;
    return props.events.slice(start, start + PAGE_SIZE);
});

const eventsRangeStart = computed(() =>
    props.events.length ? (eventsPage.value - 1) * PAGE_SIZE + 1 : 0
);
const eventsRangeEnd = computed(() =>
    Math.min(eventsPage.value * PAGE_SIZE, props.events.length)
);

// Clamp pages if live refresh changes list length
watch(totalTelemetryPages, (max) => {
    if (telemetryPage.value > max) telemetryPage.value = max;
});
watch(totalEventPages, (max) => {
    if (eventsPage.value > max) eventsPage.value = max;
});

const prevTelemetryPage = () => {
    if (telemetryPage.value > 1) telemetryPage.value--;
};
const nextTelemetryPage = () => {
    if (telemetryPage.value < totalTelemetryPages.value) telemetryPage.value++;
};

const prevEventPage = () => {
    if (eventsPage.value > 1) eventsPage.value--;
};
const nextEventPage = () => {
    if (eventsPage.value < totalEventPages.value) eventsPage.value++;
};

// ========== Computed Stats ==========
const totalReadings = computed(() => props.telemetry.length);

const average = (field) => {
    const values = props.telemetry
        .map(item => Number(item[field]))
        .filter(value => Number.isFinite(value));
    if (!values.length) return 'N/A';
    return (values.reduce((sum, value) => sum + value, 0) / values.length).toFixed(1);
};

const latest = computed(() =>
    props.telemetry.length ? props.telemetry[props.telemetry.length - 1] : null
);

const fogEvents = computed(() =>
    props.events
        .filter(event => event.type?.toLowerCase() === 'fog')
        .sort((a, b) => new Date(b.started_at) - new Date(a.started_at))
);

const fogEventsWithDuration = computed(() =>
    fogEvents.value.filter(event =>
        event.duration_ms !== null &&
        event.duration_ms !== undefined &&
        Number.isFinite(Number(event.duration_ms)) &&
        Number(event.duration_ms) >= 0
    )
);

const fogDurationAnalysis = computed(() => {
    const durations = fogEventsWithDuration.value.map(event => Number(event.duration_ms));
    if (!durations.length) {
        return { total: fogEvents.value.length, average: null, longest: null };
    }
    return {
        total: fogEvents.value.length,
        average: durations.reduce((sum, value) => sum + value, 0) / durations.length,
        longest: Math.max(...durations),
    };
});

const formatDuration = (milliseconds) => {
    if (milliseconds === null || milliseconds === undefined) return 'Not recorded';
    const seconds = Number(milliseconds) / 1000;
    return `${seconds.toFixed(2)} seconds`;
};

const gaitAnalysis = computed(() => {
    const averagePressure = (field) => {
        const values = props.telemetry
            .map(item => Number(item[field]))
            .filter(value => Number.isFinite(value));
        if (!values.length) return 'N/A';
        return (values.reduce((sum, value) => sum + value, 0) / values.length).toFixed(1);
    };

    const countEvents = (type) =>
        props.events.filter(event => event.type?.toLowerCase() === type).length;

    return {
        averageHeelPressure: averagePressure('fsr_heel'),
        averageToePressure: averagePressure('fsr_toe'),
        averageMet1Pressure: averagePressure('fsr_met1'),
        averageMet5Pressure: averagePressure('fsr_met5'),
        totalSteps: countEvents('step'),
        heelStrikes: countEvents('heel_strike'),
        toeOffs: countEvents('toe_off'),
        fogEvents: countEvents('fog'),
    };
});

const formatDate = (date) => {
    if (!date) return 'Not available';
    return new Date(date).toLocaleString();
};

// ========== Charts ==========
const chartLabels = computed(() =>
    props.telemetry.map(reading => {
        if (!reading.recorded_at) return '';
        return new Date(reading.recorded_at).toLocaleTimeString();
    })
);

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                color: isDark.value ? '#BAE6FD' : '#0F172A',
            },
        },
    },
    scales: {
        x: {
            title: {
                display: true,
                text: 'Recording Time',
                color: isDark.value ? '#93C5FD' : '#475569',
            },
            ticks: {
                color: isDark.value ? '#93C5FD' : '#475569',
            },
            grid: {
                color: isDark.value ? 'rgba(56,189,248,0.1)' : 'rgba(15,23,42,0.06)',
            },
        },
        y: {
            beginAtZero: true,
            ticks: {
                color: isDark.value ? '#93C5FD' : '#475569',
            },
            grid: {
                color: isDark.value ? 'rgba(56,189,248,0.1)' : 'rgba(15,23,42,0.06)',
            },
        },
    },
}));

const pressureChartData = computed(() => ({
    labels: chartLabels.value,
    datasets: [
        {
            label: 'Heel',
            data: props.telemetry.map(item => item.fsr_heel),
            borderColor: '#38BDF8',
            backgroundColor: '#38BDF8',
            tension: 0.3,
        },
        {
            label: 'Big Toe',
            data: props.telemetry.map(item => item.fsr_toe),
            borderColor: '#1B9AF7',
            backgroundColor: '#1B9AF7',
            tension: 0.3,
        },
        {
            label: '1st Metatarsal',
            data: props.telemetry.map(item => item.fsr_met1),
            borderColor: '#f59e0b',
            backgroundColor: '#f59e0b',
            tension: 0.3,
        },
        {
            label: '5th Metatarsal',
            data: props.telemetry.map(item => item.fsr_met5),
            borderColor: '#a855f7',
            backgroundColor: '#a855f7',
            tension: 0.3,
        },
    ],
}));

const heartRateChartData = computed(() => ({
    labels: chartLabels.value,
    datasets: [
        {
            label: 'Heart Rate (BPM)',
            data: props.telemetry.map(item => item.hr),
            borderColor: '#ef4444',
            backgroundColor: 'rgba(239, 68, 68, 0.15)',
            fill: true,
            tension: 0.3,
        },
    ],
}));

const temperatureChartData = computed(() => ({
    labels: chartLabels.value,
    datasets: [
        {
            label: 'Foot Temperature (°C)',
            data: props.telemetry.map(item => item.skin_temp_c),
            borderColor: '#f97316',
            backgroundColor: 'rgba(249, 115, 22, 0.15)',
            fill: true,
            tension: 0.3,
        },
    ],
}));
</script>

<template>
    <Head :title="`Historical Session #${session.id}`" />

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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Session Archive</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">
                        Historical Session #{{ session.id }}
                    </h2>
                    <p class="mt-1 text-sm text-sky-100/90">
                        Saved Smart Step sensor data and gait activity.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <Link
                        :href="route('historical-data.index')"
                        title="Back to Historical Data"
                        class="inline-flex items-center justify-center rounded-xl bg-white/15 border border-white/30 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white hover:bg-white/25 transition"
                    >
                        ← Back
                    </Link>
                    <a
                        :href="route('gait-reports.download', session.id)"
                        class="inline-flex items-center justify-center rounded-xl bg-white text-[#0D47A1] px-4 py-2 text-xs font-bold uppercase tracking-wider hover:bg-sky-50 transition shadow"
                    >
                        Download PDF
                    </a>
                </div>
            </div>

            <!-- Auto-refresh status -->
            <div :class="['flex flex-wrap items-center justify-between gap-2 rounded-2xl border px-4 py-3', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                <div class="flex items-center gap-2">
                    <span class="relative flex h-3 w-3">
                        <span class="absolute inline-flex h-full w-full rounded-full bg-sky-400 opacity-75" :class="{ 'animate-ping': !isRefreshing }"></span>
                        <span class="relative inline-flex rounded-full h-3 w-3 bg-sky-400"></span>
                    </span>
                    <span class="text-sm font-semibold" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">
                        {{ isRefreshing ? 'Updating data...' : 'Automatic updates enabled' }}
                    </span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        Last updated: {{ lastUpdatedText }}
                    </span>
                    <button
                        type="button"
                        @click="refreshData"
                        :disabled="isRefreshing"
                        class="text-xs font-bold uppercase tracking-wider text-sky-400 hover:underline disabled:opacity-50"
                    >
                        Refresh now
                    </button>
                </div>
            </div>

            <!-- Session Info -->
            <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div class="flex flex-wrap justify-between gap-4">
                    <div>
                        <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">
                            {{ session.patient?.name || 'Unknown customer' }}
                        </h3>
                        <p class="text-sm mt-0.5" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">
                            Session #{{ session.id }}
                        </p>
                    </div>
                    <span
                        class="px-3 py-1 rounded-full text-xs font-bold border h-fit"
                        :class="session.ended_at
                            ? (isDark ? 'bg-slate-500/20 text-slate-300 border-slate-500/30' : 'bg-gray-100 text-gray-700 border-gray-200')
                            : (isDark ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-green-100 text-green-700 border-green-200')"
                    >
                        {{ session.ended_at ? 'Completed' : 'Active' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Started At</p>
                        <p class="font-semibold text-sm mt-1" :class="isDark ? 'text-sky-100' : 'text-slate-800'">{{ formatDate(session.started_at) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Ended At</p>
                        <p class="font-semibold text-sm mt-1" :class="isDark ? 'text-sky-100' : 'text-slate-800'">{{ formatDate(session.ended_at) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Session Type</p>
                        <p class="font-semibold text-sm mt-1" :class="isDark ? 'text-sky-100' : 'text-slate-800'">{{ session.type || 'General gait monitoring' }}</p>
                    </div>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Total Readings</p>
                    <p class="text-3xl font-extrabold mt-2" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ totalReadings }}</p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Average Heart Rate</p>
                    <p class="text-3xl font-extrabold mt-2" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">
                        {{ average('hr') }} <span class="text-sm font-normal">BPM</span>
                    </p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Average Foot Temperature</p>
                    <p class="text-3xl font-extrabold mt-2" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">
                        {{ average('skin_temp_c') }} <span class="text-sm font-normal">°C</span>
                    </p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Recorded Gait Events</p>
                    <p class="text-3xl font-extrabold mt-2" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ events.length }}</p>
                </div>
            </div>

            <!-- Gait Analysis -->
            <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div class="mb-6">
                    <h3 :class="['text-xl font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Gait Analysis</h3>
                    <p class="text-sm mt-0.5" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">
                        Calculated indicators from recorded sensor readings and gait events.
                    </p>
                </div>

                <h4 :class="['text-sm font-bold uppercase tracking-wider mb-4', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">Average Foot Pressure</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                    <div :class="['rounded-xl border p-5', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Heel</p>
                        <p class="text-2xl font-extrabold text-sky-400 mt-2">{{ gaitAnalysis.averageHeelPressure }}</p>
                    </div>
                    <div :class="['rounded-xl border p-5', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Big Toe</p>
                        <p class="text-2xl font-extrabold text-cyan-400 mt-2">{{ gaitAnalysis.averageToePressure }}</p>
                    </div>
                    <div :class="['rounded-xl border p-5', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">1st Metatarsal</p>
                        <p class="text-2xl font-extrabold text-amber-400 mt-2">{{ gaitAnalysis.averageMet1Pressure }}</p>
                    </div>
                    <div :class="['rounded-xl border p-5', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">5th Metatarsal</p>
                        <p class="text-2xl font-extrabold text-purple-400 mt-2">{{ gaitAnalysis.averageMet5Pressure }}</p>
                    </div>
                </div>

                <h4 :class="['text-sm font-bold uppercase tracking-wider mb-4', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">Recorded Gait Events</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div :class="['rounded-xl border p-5', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Total Steps</p>
                        <p class="text-2xl font-extrabold mt-2" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ gaitAnalysis.totalSteps }}</p>
                    </div>
                    <div :class="['rounded-xl border p-5', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Heel Strikes</p>
                        <p class="text-2xl font-extrabold mt-2" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ gaitAnalysis.heelStrikes }}</p>
                    </div>
                    <div :class="['rounded-xl border p-5', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Toe Offs</p>
                        <p class="text-2xl font-extrabold mt-2" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ gaitAnalysis.toeOffs }}</p>
                    </div>
                    <div :class="['rounded-xl border p-5', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">FOG Events</p>
                        <p class="text-2xl font-extrabold mt-2" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ gaitAnalysis.fogEvents }}</p>
                    </div>
                </div>

                <p class="text-xs mt-5" :class="isDark ? 'text-sky-300/60' : 'text-slate-500'">
                    These indicators are based on recorded data. They are intended for demonstration and rehabilitation monitoring, not clinical diagnosis.
                </p>
            </div>

            <!-- FOG Duration Analysis -->
            <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div class="mb-6">
                    <h3 :class="['text-xl font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Freezing of Gait (FOG) Duration Analysis</h3>
                    <p class="text-sm mt-0.5" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">
                        Duration statistics calculated from saved FOG events in this session.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-xl border border-red-400/40 bg-red-500/15 p-5">
                        <p class="text-xs font-semibold uppercase tracking-wider text-red-300">Total FOG Episodes</p>
                        <p class="text-3xl font-extrabold text-red-400 mt-2">{{ fogDurationAnalysis.total }}</p>
                    </div>
                    <div :class="['rounded-xl border p-5', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Average FOG Duration</p>
                        <p class="text-2xl font-extrabold mt-2" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">
                            {{ fogDurationAnalysis.average !== null ? formatDuration(fogDurationAnalysis.average) : 'N/A' }}
                        </p>
                    </div>
                    <div :class="['rounded-xl border p-5', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Longest FOG Episode</p>
                        <p class="text-2xl font-extrabold mt-2" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">
                            {{ fogDurationAnalysis.longest !== null ? formatDuration(fogDurationAnalysis.longest) : 'N/A' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- FOG Episode History (paginated 20 per page) -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['p-6 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">FOG Episode History</h3>
                    <p class="text-sm mt-0.5" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">
                        Individual freezing-of-gait episodes recorded during this session (20 per page).
                    </p>
                </div>

                <div v-if="fogEvents.length" class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead :class="isDark ? 'bg-[#0A2540] text-sky-300' : 'bg-sky-50 text-[#0D47A1]'">
                            <tr>
                                <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-wider">Episode</th>
                                <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-wider">Date and Time</th>
                                <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-wider">Duration</th>
                                <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                            <tr
                                v-for="(event, index) in fogEvents.slice((eventsPage - 1) * PAGE_SIZE, eventsPage * PAGE_SIZE)"
                                :key="event.id"
                                :class="isDark ? 'hover:bg-[#0D47A1]/40' : 'hover:bg-sky-50/70'"
                            >
                                <td class="px-6 py-4 font-bold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">
                                    FOG #{{ fogEvents.length - ((eventsPage - 1) * PAGE_SIZE + index) }}
                                </td>
                                <td class="px-6 py-4" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ formatDate(event.started_at) }}</td>
                                <td class="px-6 py-4 font-semibold" :class="isDark ? 'text-white' : 'text-slate-800'">{{ formatDuration(event.duration_ms) }}</td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-red-500/20 text-red-300 border border-red-400/40">Recorded</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p v-else class="p-6 text-center text-sm" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                    No FOG episodes have been recorded for this session.
                </p>

                <!-- FOG pagination -->
                <div v-if="fogEvents.length > PAGE_SIZE" :class="['flex items-center justify-between border-t px-6 py-4', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <p class="text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        FOG episodes page {{ eventsPage }} of {{ totalEventPages }}
                    </p>
                    <div class="flex gap-2">
                        <button
                            type="button"
                            @click="prevEventPage"
                            :disabled="eventsPage <= 1"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold border transition disabled:opacity-40"
                            :class="isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-sky-200 hover:bg-[#0D47A1]' : 'bg-sky-50 border-sky-300 text-[#0D47A1] hover:bg-sky-100'"
                        >
                            ← Prev
                        </button>
                        <button
                            type="button"
                            @click="nextEventPage"
                            :disabled="eventsPage >= totalEventPages"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold border transition disabled:opacity-40"
                            :class="isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-sky-200 hover:bg-[#0D47A1]' : 'bg-sky-50 border-sky-300 text-[#0D47A1] hover:bg-sky-100'"
                        >
                            Next →
                        </button>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="space-y-6">
                <div>
                    <h3 :class="['text-xl font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Sensor Data Analysis</h3>
                    <p class="text-sm mt-0.5" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">
                        Visual representation of recorded sensor readings throughout the session.
                    </p>
                </div>

                <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <h4 :class="['text-base font-bold mb-1', isDark ? 'text-white' : 'text-[#0D47A1]']">Foot Pressure Distribution</h4>
                    <p class="text-xs mb-5" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">Pressure readings from all four FSR sensors.</p>
                    <div v-if="telemetry.length" class="h-80">
                        <Line :data="pressureChartData" :options="chartOptions" />
                    </div>
                    <p v-else class="py-10 text-center text-sm" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">No pressure data available.</p>
                </div>

                <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <h4 :class="['text-base font-bold mb-1', isDark ? 'text-white' : 'text-[#0D47A1]']">Heart Rate History</h4>
                    <p class="text-xs mb-5" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">Heart rate readings in beats per minute.</p>
                    <div v-if="telemetry.some(item => item.hr !== null && item.hr !== undefined)" class="h-72">
                        <Line :data="heartRateChartData" :options="chartOptions" />
                    </div>
                    <p v-else class="py-10 text-center text-sm" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">No heart rate data available.</p>
                </div>

                <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <h4 :class="['text-base font-bold mb-1', isDark ? 'text-white' : 'text-[#0D47A1]']">Foot Temperature History</h4>
                    <p class="text-xs mb-5" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">Temperature readings in degrees Celsius.</p>
                    <div v-if="telemetry.some(item => item.skin_temp_c !== null && item.skin_temp_c !== undefined)" class="h-72">
                        <Line :data="temperatureChartData" :options="chartOptions" />
                    </div>
                    <p v-else class="py-10 text-center text-sm" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">No temperature data available.</p>
                </div>
            </div>

            <!-- Latest Sensor Readings -->
            <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <h3 :class="['text-lg font-bold mb-5', isDark ? 'text-white' : 'text-[#0D47A1]']">Latest Sensor Readings</h3>
                <div v-if="latest" class="grid grid-cols-2 md:grid-cols-4 gap-5">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Heel Pressure</p>
                        <p class="text-xl font-bold mt-1" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ latest.fsr_heel ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Big Toe Pressure</p>
                        <p class="text-xl font-bold mt-1" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ latest.fsr_toe ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">1st Metatarsal</p>
                        <p class="text-xl font-bold mt-1" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ latest.fsr_met1 ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">5th Metatarsal</p>
                        <p class="text-xl font-bold mt-1" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ latest.fsr_met5 ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Heart Rate</p>
                        <p class="text-xl font-bold mt-1" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ latest.hr ?? 'N/A' }} BPM</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Foot Temperature</p>
                        <p class="text-xl font-bold mt-1" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ latest.skin_temp_c ?? 'N/A' }} °C</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Acceleration Z</p>
                        <p class="text-xl font-bold mt-1" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ latest.az ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Battery</p>
                        <p class="text-xl font-bold mt-1" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">{{ latest.battery_pct ?? 'N/A' }}%</p>
                    </div>
                </div>
                <p v-else class="text-sm" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">No sensor readings have been recorded for this session.</p>
            </div>

            <!-- Telemetry Table — Paginated (20 per page) -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['p-6 border-b flex flex-wrap items-center justify-between gap-3', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <div>
                        <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Sensor Reading History</h3>
                        <p class="text-sm mt-0.5" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">
                            Individual records saved in the database (20 per page).
                        </p>
                    </div>
                    <span class="rounded-full bg-sky-500/20 border border-sky-400/40 px-3 py-1 text-xs font-bold text-sky-300">
                        Page {{ telemetryPage }} of {{ totalTelemetryPages }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead :class="isDark ? 'bg-[#0A2540] text-sky-300' : 'bg-sky-50 text-[#0D47A1]'">
                            <tr>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Time</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Heel</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Toe</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Met 1</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Met 5</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Heart Rate</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Temp °C</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Battery</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                            <tr
                                v-for="reading in paginatedTelemetry"
                                :key="reading.id"
                                :class="isDark ? 'hover:bg-[#0D47A1]/40' : 'hover:bg-sky-50/70'"
                            >
                                <td class="px-4 py-3 whitespace-nowrap text-xs" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">
                                    {{ formatDate(reading.recorded_at) }}
                                </td>
                                <td class="px-4 py-3" :class="isDark ? 'text-sky-100' : 'text-slate-700'">{{ reading.fsr_heel }}</td>
                                <td class="px-4 py-3" :class="isDark ? 'text-sky-100' : 'text-slate-700'">{{ reading.fsr_toe }}</td>
                                <td class="px-4 py-3" :class="isDark ? 'text-sky-100' : 'text-slate-700'">{{ reading.fsr_met1 }}</td>
                                <td class="px-4 py-3" :class="isDark ? 'text-sky-100' : 'text-slate-700'">{{ reading.fsr_met5 }}</td>
                                <td class="px-4 py-3" :class="isDark ? 'text-sky-100' : 'text-slate-700'">{{ reading.hr ?? 'N/A' }}</td>
                                <td class="px-4 py-3" :class="isDark ? 'text-sky-100' : 'text-slate-700'">{{ reading.skin_temp_c ?? 'N/A' }}</td>
                                <td class="px-4 py-3" :class="isDark ? 'text-sky-100' : 'text-slate-700'">{{ reading.battery_pct ?? 'N/A' }}%</td>
                            </tr>
                            <tr v-if="telemetry.length === 0">
                                <td colspan="8" class="px-6 py-10 text-center" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">
                                    No historical readings available.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Telemetry pagination -->
                <div v-if="telemetry.length" :class="['flex flex-col items-center justify-between gap-3 border-t px-4 py-4 sm:flex-row sm:px-6', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <p class="text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        Showing <strong>{{ telemetryRangeStart }}</strong>–<strong>{{ telemetryRangeEnd }}</strong> of <strong>{{ telemetry.length }}</strong> readings
                    </p>
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            @click="prevTelemetryPage"
                            :disabled="telemetryPage <= 1"
                            class="rounded-lg px-3 py-1.5 text-xs font-bold border transition disabled:opacity-40"
                            :class="isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-sky-200 hover:bg-[#0D47A1]' : 'bg-sky-50 border-sky-300 text-[#0D47A1] hover:bg-sky-100'"
                        >
                            ← Prev
                        </button>

                        <span class="px-3 py-1.5 text-xs font-bold" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">
                            {{ telemetryPage }} / {{ totalTelemetryPages }}
                        </span>

                        <button
                            type="button"
                            @click="nextTelemetryPage"
                            :disabled="telemetryPage >= totalTelemetryPages"
                            class="rounded-lg px-3 py-1.5 text-xs font-bold border transition disabled:opacity-40"
                            :class="isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-sky-200 hover:bg-[#0D47A1]' : 'bg-sky-50 border-sky-300 text-[#0D47A1] hover:bg-sky-100'"
                        >
                            Next →
                        </button>
                    </div>
                </div>
            </div>

            <!-- Gait Events — Paginated (20 per page) -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['p-6 border-b flex flex-wrap items-center justify-between gap-3', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <div>
                        <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Gait Events</h3>
                        <p class="text-sm mt-0.5" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">
                            Detected gait events saved for this session (20 per page).
                        </p>
                    </div>
                    <span class="rounded-full bg-sky-500/20 border border-sky-400/40 px-3 py-1 text-xs font-bold text-sky-300">
                        Page {{ eventsPage }} of {{ totalEventPages }}
                    </span>
                </div>

                <div class="p-6">
                    <div v-if="events.length">
                        <div
                            v-for="event in paginatedEvents"
                            :key="event.id"
                            :class="['flex justify-between items-center border-b py-3 last:border-0', isDark ? 'border-[#1B4F8A]/60' : 'border-sky-100']"
                        >
                            <div>
                                <p class="font-bold text-sm" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">
                                    {{ event.type.replaceAll('_', ' ').toUpperCase() }}
                                </p>
                                <p class="text-xs mt-0.5" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                                    {{ formatDate(event.started_at) }}
                                </p>
                            </div>
                            <span class="text-sm font-semibold text-sky-400">
                                {{ formatDuration(event.duration_ms) }}
                            </span>
                        </div>
                    </div>
                    <p v-else class="text-sm text-center py-6" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">
                        No gait events have been recorded for this session.
                    </p>
                </div>

                <!-- Events pagination -->
                <div v-if="events.length > PAGE_SIZE" :class="['flex flex-col items-center justify-between gap-3 border-t px-6 py-4 sm:flex-row', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <p class="text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        Showing <strong>{{ eventsRangeStart }}</strong>–<strong>{{ eventsRangeEnd }}</strong> of <strong>{{ events.length }}</strong> events
                    </p>
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            @click="prevEventPage"
                            :disabled="eventsPage <= 1"
                            class="rounded-lg px-3 py-1.5 text-xs font-bold border transition disabled:opacity-40"
                            :class="isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-sky-200 hover:bg-[#0D47A1]' : 'bg-sky-50 border-sky-300 text-[#0D47A1] hover:bg-sky-100'"
                        >
                            ← Prev
                        </button>
                        <span class="px-3 py-1.5 text-xs font-bold" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">
                            {{ eventsPage }} / {{ totalEventPages }}
                        </span>
                        <button
                            type="button"
                            @click="nextEventPage"
                            :disabled="eventsPage >= totalEventPages"
                            class="rounded-lg px-3 py-1.5 text-xs font-bold border transition disabled:opacity-40"
                            :class="isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-sky-200 hover:bg-[#0D47A1]' : 'bg-sky-50 border-sky-300 text-[#0D47A1] hover:bg-sky-100'"
                        >
                            Next →
                        </button>
                    </div>
                </div>
            </div>

            <p class="text-xs text-center" :class="isDark ? 'text-sky-300/50' : 'text-slate-500'">
                Historical sensor data is for demonstration and monitoring. Simulated readings are not clinical measurements.
            </p>
        </div>
    </AuthenticatedLayout>
</template>