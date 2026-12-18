
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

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
    session: {
        type: Object,
        required: true,
    },
    telemetry: {
        type: Array,
        default: () => [],
    },
    events: {
        type: Array,
        default: () => [],
    },
});

// Automatic refresh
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
        onSuccess: () => {
            lastUpdated.value = new Date();
        },
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
};

const lastUpdatedText = computed(() => {
    return lastUpdated.value.toLocaleTimeString();
});

onMounted(() => {
    refreshInterval = setInterval(refreshData, 5000);
});

onUnmounted(() => {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
});

const totalReadings = computed(() => props.telemetry.length);

const average = (field) => {
    const values = props.telemetry
        .map(item => Number(item[field]))
        .filter(value => Number.isFinite(value));

    if (!values.length) return 'N/A';

    return (
        values.reduce((sum, value) => sum + value, 0) / values.length
    ).toFixed(1);
};

const latest = computed(() => {
    return props.telemetry.length
        ? props.telemetry[props.telemetry.length - 1]
        : null;
});

// FOG episode history and duration analysis
const fogEvents = computed(() => {
    return props.events
        .filter(event => event.type?.toLowerCase() === 'fog')
        .sort((a, b) => {
            return new Date(b.started_at) - new Date(a.started_at);
        });
});

const fogEventsWithDuration = computed(() => {
    return fogEvents.value.filter(event => {
        return event.duration_ms !== null
            && event.duration_ms !== undefined
            && Number.isFinite(Number(event.duration_ms))
            && Number(event.duration_ms) >= 0;
    });
});

const fogDurationAnalysis = computed(() => {
    const durations = fogEventsWithDuration.value.map(
        event => Number(event.duration_ms)
    );

    if (!durations.length) {
        return {
            total: fogEvents.value.length,
            average: null,
            longest: null,
        };
    }

    return {
        total: fogEvents.value.length,
        average: durations.reduce((sum, value) => sum + value, 0)
            / durations.length,
        longest: Math.max(...durations),
    };
});

const formatDuration = (milliseconds) => {
    if (milliseconds === null || milliseconds === undefined) {
        return 'Not recorded';
    }

    const seconds = Number(milliseconds) / 1000;

    return `${seconds.toFixed(2)} seconds`;
};

// Gait analysis calculations
const gaitAnalysis = computed(() => {
    const averagePressure = (field) => {
        const values = props.telemetry
            .map(item => Number(item[field]))
            .filter(value => Number.isFinite(value));

        if (!values.length) return 'N/A';

        return (
            values.reduce((sum, value) => sum + value, 0) / values.length
        ).toFixed(1);
    };

    const countEvents = (type) => {
        return props.events.filter(
            event => event.type?.toLowerCase() === type
        ).length;
    };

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

// Chart labels
const chartLabels = computed(() => {
    return props.telemetry.map(reading => {
        if (!reading.recorded_at) return '';

        return new Date(reading.recorded_at).toLocaleTimeString();
    });
});

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    interaction: {
        mode: 'index',
        intersect: false,
    },
    plugins: {
        legend: {
            position: 'bottom',
        },
    },
    scales: {
        x: {
            title: {
                display: true,
                text: 'Recording Time',
            },
        },
        y: {
            beginAtZero: true,
        },
    },
};

const pressureChartData = computed(() => ({
    labels: chartLabels.value,
    datasets: [
        {
            label: 'Heel',
            data: props.telemetry.map(item => item.fsr_heel),
            borderColor: '#16a34a',
            backgroundColor: '#16a34a',
            tension: 0.3,
        },
        {
            label: 'Big Toe',
            data: props.telemetry.map(item => item.fsr_toe),
            borderColor: '#2563eb',
            backgroundColor: '#2563eb',
            tension: 0.3,
        },
        {
            label: '1st Metatarsal',
            data: props.telemetry.map(item => item.fsr_met1),
            borderColor: '#d97706',
            backgroundColor: '#d97706',
            tension: 0.3,
        },
        {
            label: '5th Metatarsal',
            data: props.telemetry.map(item => item.fsr_met5),
            borderColor: '#9333ea',
            backgroundColor: '#9333ea',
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
            borderColor: '#dc2626',
            backgroundColor: 'rgba(220, 38, 38, 0.12)',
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
            borderColor: '#ea580c',
            backgroundColor: 'rgba(234, 88, 12, 0.12)',
            fill: true,
            tension: 0.3,
        },
    ],
}));
</script>

<template>
    <Head :title="`Historical Session #${session.id}`" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold text-gray-800">
                    Historical Session #{{ session.id }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Saved SMARTSTEP sensor data and gait activity.
                </p>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                <!-- Navigation and PDF Download -->
                <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
                    <Link
                        :href="route('historical-data.index')"
                        class="text-green-700 hover:text-green-900 font-semibold text-sm"
                    >
                        ← Back to Historical Data
                    </Link>

                    <a
                        :href="route('gait-reports.download', session.id)"
                        class="inline-flex items-center px-5 py-2.5 bg-green-700 text-white rounded-lg font-semibold text-sm hover:bg-green-800 transition"
                    >
                        Download PDF Report
                    </a>
                </div>

                <!-- Automatic Refresh Status -->
                <div class="flex flex-wrap items-center justify-between gap-2 mb-6 bg-green-50 border border-green-100 rounded-lg px-4 py-3">
                    <div class="flex items-center gap-2">
                        <span class="relative flex h-3 w-3">
                            <span
                                class="absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"
                                :class="{ 'animate-ping': !isRefreshing }"
                            ></span>
                            <span class="relative inline-flex rounded-full h-3 w-3 bg-green-600"></span>
                        </span>

                        <span class="text-sm font-medium text-green-800">
                            {{ isRefreshing ? 'Updating data...' : 'Automatic updates enabled' }}
                        </span>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="text-xs text-gray-600">
                            Last updated: {{ lastUpdatedText }}
                        </span>

                        <button
                            type="button"
                            @click="refreshData"
                            :disabled="isRefreshing"
                            class="text-sm font-semibold text-green-700 hover:text-green-900 disabled:opacity-50"
                        >
                            Refresh now
                        </button>
                    </div>
                </div>

                <!-- Session Information -->
                <div class="bg-white rounded-xl shadow-sm border p-6 mb-6">
                    <div class="flex flex-wrap justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">
                                {{ session.patient?.name || 'Unknown patient' }}
                            </h3>
                            <p class="text-sm text-gray-500 mt-1">
                                Session #{{ session.id }}
                            </p>
                        </div>

                        <span
                            class="px-3 py-1 rounded-full text-sm font-medium h-fit"
                            :class="session.ended_at
                                ? 'bg-gray-100 text-gray-700'
                                : 'bg-green-100 text-green-700'"
                        >
                            {{ session.ended_at ? 'Completed' : 'Active' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-6">
                        <div>
                            <p class="text-xs text-gray-500 uppercase">Started At</p>
                            <p class="font-medium text-gray-800 mt-1">
                                {{ formatDate(session.started_at) }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500 uppercase">Ended At</p>
                            <p class="font-medium text-gray-800 mt-1">
                                {{ formatDate(session.ended_at) }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500 uppercase">Session Type</p>
                            <p class="font-medium text-gray-800 mt-1">
                                {{ session.type || 'General gait monitoring' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Summary Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
                    <div class="bg-white rounded-xl shadow-sm border p-5">
                        <p class="text-sm text-gray-500">Total Readings</p>
                        <p class="text-3xl font-bold text-green-700 mt-2">
                            {{ totalReadings }}
                        </p>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border p-5">
                        <p class="text-sm text-gray-500">Average Heart Rate</p>
                        <p class="text-3xl font-bold text-gray-800 mt-2">
                            {{ average('hr') }}
                            <span class="text-sm font-normal">BPM</span>
                        </p>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border p-5">
                        <p class="text-sm text-gray-500">Average Foot Temperature</p>
                        <p class="text-3xl font-bold text-gray-800 mt-2">
                            {{ average('skin_temp_c') }}
                            <span class="text-sm font-normal">°C</span>
                        </p>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border p-5">
                        <p class="text-sm text-gray-500">Recorded Gait Events</p>
                        <p class="text-3xl font-bold text-gray-800 mt-2">
                            {{ events.length }}
                        </p>
                    </div>
                </div>

                <!-- Gait Analysis -->
                <div class="bg-white rounded-xl shadow-sm border p-6 mb-6">
                    <div class="mb-6">
                        <h3 class="text-xl font-semibold text-gray-800">
                            Gait Analysis
                        </h3>
                        <p class="text-sm text-gray-500 mt-1">
                            Calculated indicators from recorded sensor readings and gait events.
                        </p>
                    </div>

                    <h4 class="text-base font-semibold text-gray-700 mb-4">
                        Average Foot Pressure
                    </h4>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                        <div class="bg-gray-50 rounded-xl p-5">
                            <p class="text-sm text-gray-500">Heel</p>
                            <p class="text-2xl font-bold text-green-700 mt-2">
                                {{ gaitAnalysis.averageHeelPressure }}
                            </p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-5">
                            <p class="text-sm text-gray-500">Big Toe</p>
                            <p class="text-2xl font-bold text-blue-700 mt-2">
                                {{ gaitAnalysis.averageToePressure }}
                            </p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-5">
                            <p class="text-sm text-gray-500">1st Metatarsal</p>
                            <p class="text-2xl font-bold text-orange-700 mt-2">
                                {{ gaitAnalysis.averageMet1Pressure }}
                            </p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-5">
                            <p class="text-sm text-gray-500">5th Metatarsal</p>
                            <p class="text-2xl font-bold text-purple-700 mt-2">
                                {{ gaitAnalysis.averageMet5Pressure }}
                            </p>
                        </div>
                    </div>

                    <h4 class="text-base font-semibold text-gray-700 mb-4">
                        Recorded Gait Events
                    </h4>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="bg-gray-50 rounded-xl p-5">
                            <p class="text-sm text-gray-500">Total Steps</p>
                            <p class="text-2xl font-bold text-gray-800 mt-2">
                                {{ gaitAnalysis.totalSteps }}
                            </p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-5">
                            <p class="text-sm text-gray-500">Heel Strikes</p>
                            <p class="text-2xl font-bold text-gray-800 mt-2">
                                {{ gaitAnalysis.heelStrikes }}
                            </p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-5">
                            <p class="text-sm text-gray-500">Toe Offs</p>
                            <p class="text-2xl font-bold text-gray-800 mt-2">
                                {{ gaitAnalysis.toeOffs }}
                            </p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-5">
                            <p class="text-sm text-gray-500">FOG Events</p>
                            <p class="text-2xl font-bold text-gray-800 mt-2">
                                {{ gaitAnalysis.fogEvents }}
                            </p>
                        </div>
                    </div>

                    <p class="text-xs text-gray-400 mt-5">
                        These indicators are based on recorded data. They are intended
                        for demonstration and rehabilitation monitoring, not clinical diagnosis.
                    </p>
                </div>

                <!-- FOG Duration Analysis -->
                <div class="bg-white rounded-xl shadow-sm border p-6 mb-6">
                    <div class="mb-6">
                        <h3 class="text-xl font-semibold text-gray-800">
                            Freezing of Gait (FOG) Duration Analysis
                        </h3>
                        <p class="text-sm text-gray-500 mt-1">
                            Duration statistics calculated from saved FOG events in this session.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-red-50 rounded-xl p-5">
                            <p class="text-sm text-gray-600">Total FOG Episodes</p>
                            <p class="text-3xl font-bold text-red-700 mt-2">
                                {{ fogDurationAnalysis.total }}
                            </p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-5">
                            <p class="text-sm text-gray-600">Average FOG Duration</p>
                            <p class="text-2xl font-bold text-gray-800 mt-2">
                                {{ fogDurationAnalysis.average !== null
                                    ? formatDuration(fogDurationAnalysis.average)
                                    : 'N/A' }}
                            </p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-5">
                            <p class="text-sm text-gray-600">Longest FOG Episode</p>
                            <p class="text-2xl font-bold text-gray-800 mt-2">
                                {{ fogDurationAnalysis.longest !== null
                                    ? formatDuration(fogDurationAnalysis.longest)
                                    : 'N/A' }}
                            </p>
                        </div>
                    </div>

                    <p class="text-xs text-gray-400 mt-4">
                        Duration statistics use FOG events that have a saved duration.
                        These prototype detections are for demonstration and monitoring,
                        not clinical diagnosis.
                    </p>
                </div>

                <!-- FOG Episode History -->
                <div class="bg-white rounded-xl shadow-sm border overflow-hidden mb-6">
                    <div class="p-6 border-b">
                        <h3 class="text-lg font-semibold text-gray-800">
                            FOG Episode History
                        </h3>
                        <p class="text-sm text-gray-500 mt-1">
                            Individual freezing-of-gait episodes recorded during this session.
                        </p>
                    </div>

                    <div v-if="fogEvents.length" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs uppercase text-gray-500">
                                        Episode
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs uppercase text-gray-500">
                                        Date and Time
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs uppercase text-gray-500">
                                        Duration
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs uppercase text-gray-500">
                                        Status
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200">
                                <tr
                                    v-for="(event, index) in fogEvents"
                                    :key="event.id"
                                    class="hover:bg-gray-50"
                                >
                                    <td class="px-6 py-4 text-sm font-medium text-gray-800">
                                        FOG #{{ fogEvents.length - index }}
                                    </td>

                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        {{ formatDate(event.started_at) }}
                                    </td>

                                    <td class="px-6 py-4 text-sm font-semibold text-gray-800">
                                        {{ formatDuration(event.duration_ms) }}
                                    </td>

                                    <td class="px-6 py-4">
                                        <span class="px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-700">
                                            Recorded
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <p v-else class="p-6 text-gray-500 text-center">
                        No FOG episodes have been recorded for this session.
                    </p>
                </div>

                <!-- Sensor Charts -->
                <div class="mb-6">
                    <div class="mb-5">
                        <h3 class="text-xl font-semibold text-gray-800">
                            Sensor Data Analysis
                        </h3>
                        <p class="text-sm text-gray-500 mt-1">
                            Visual representation of recorded sensor readings throughout the session.
                        </p>
                    </div>

                    <!-- Pressure Chart -->
                    <div class="bg-white rounded-xl shadow-sm border p-6 mb-6">
                        <h4 class="text-lg font-semibold text-gray-800 mb-2">
                            Foot Pressure Distribution
                        </h4>
                        <p class="text-sm text-gray-500 mb-5">
                            Pressure readings from all four FSR sensors.
                        </p>

                        <div v-if="telemetry.length" class="h-80">
                            <Line
                                :data="pressureChartData"
                                :options="chartOptions"
                            />
                        </div>

                        <p v-else class="text-gray-500 py-10 text-center">
                            No pressure data available.
                        </p>
                    </div>

                    <!-- Heart Rate Chart -->
                    <div class="bg-white rounded-xl shadow-sm border p-6 mb-6">
                        <h4 class="text-lg font-semibold text-gray-800 mb-2">
                            Heart Rate History
                        </h4>
                        <p class="text-sm text-gray-500 mb-5">
                            Heart rate readings in beats per minute.
                        </p>

                        <div
                            v-if="telemetry.some(item => item.hr !== null && item.hr !== undefined)"
                            class="h-72"
                        >
                            <Line
                                :data="heartRateChartData"
                                :options="chartOptions"
                            />
                        </div>

                        <p v-else class="text-gray-500 py-10 text-center">
                            No heart rate data available.
                        </p>
                    </div>

                    <!-- Temperature Chart -->
                    <div class="bg-white rounded-xl shadow-sm border p-6">
                        <h4 class="text-lg font-semibold text-gray-800 mb-2">
                            Foot Temperature History
                        </h4>
                        <p class="text-sm text-gray-500 mb-5">
                            Temperature readings in degrees Celsius.
                        </p>

                        <div
                            v-if="telemetry.some(item => item.skin_temp_c !== null && item.skin_temp_c !== undefined)"
                            class="h-72"
                        >
                            <Line
                                :data="temperatureChartData"
                                :options="chartOptions"
                            />
                        </div>

                        <p v-else class="text-gray-500 py-10 text-center">
                            No temperature data available.
                        </p>
                    </div>
                </div>

                <!-- Latest Sensor Values -->
                <div class="bg-white rounded-xl shadow-sm border p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-5">
                        Latest Sensor Readings
                    </h3>

                    <div v-if="latest" class="grid grid-cols-2 md:grid-cols-4 gap-5">
                        <div>
                            <p class="text-sm text-gray-500">Heel Pressure</p>
                            <p class="text-xl font-bold text-gray-800">
                                {{ latest.fsr_heel ?? 'N/A' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">Big Toe Pressure</p>
                            <p class="text-xl font-bold text-gray-800">
                                {{ latest.fsr_toe ?? 'N/A' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">1st Metatarsal</p>
                            <p class="text-xl font-bold text-gray-800">
                                {{ latest.fsr_met1 ?? 'N/A' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">5th Metatarsal</p>
                            <p class="text-xl font-bold text-gray-800">
                                {{ latest.fsr_met5 ?? 'N/A' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">Heart Rate</p>
                            <p class="text-xl font-bold text-gray-800">
                                {{ latest.hr ?? 'N/A' }} BPM
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">Foot Temperature</p>
                            <p class="text-xl font-bold text-gray-800">
                                {{ latest.skin_temp_c ?? 'N/A' }} °C
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">Acceleration Z</p>
                            <p class="text-xl font-bold text-gray-800">
                                {{ latest.az ?? 'N/A' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">Battery</p>
                            <p class="text-xl font-bold text-gray-800">
                                {{ latest.battery_pct ?? 'N/A' }}%
                            </p>
                        </div>
                    </div>

                    <p v-else class="text-gray-500">
                        No sensor readings have been recorded for this session.
                    </p>
                </div>

                <!-- Telemetry Table -->
                <div class="bg-white rounded-xl shadow-sm border overflow-hidden mb-6">
                    <div class="p-6 border-b">
                        <h3 class="text-lg font-semibold text-gray-800">
                            Sensor Reading History
                        </h3>
                        <p class="text-sm text-gray-500 mt-1">
                            Individual records saved in the database.
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs uppercase">Time</th>
                                    <th class="px-4 py-3 text-left text-xs uppercase">Heel</th>
                                    <th class="px-4 py-3 text-left text-xs uppercase">Toe</th>
                                    <th class="px-4 py-3 text-left text-xs uppercase">Met 1</th>
                                    <th class="px-4 py-3 text-left text-xs uppercase">Met 5</th>
                                    <th class="px-4 py-3 text-left text-xs uppercase">Heart Rate</th>
                                    <th class="px-4 py-3 text-left text-xs uppercase">Temp °C</th>
                                    <th class="px-4 py-3 text-left text-xs uppercase">Battery</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200">
                                <tr
                                    v-for="reading in telemetry"
                                    :key="reading.id"
                                    class="hover:bg-gray-50"
                                >
                                    <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">
                                        {{ formatDate(reading.recorded_at) }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">{{ reading.fsr_heel }}</td>
                                    <td class="px-4 py-3 text-sm">{{ reading.fsr_toe }}</td>
                                    <td class="px-4 py-3 text-sm">{{ reading.fsr_met1 }}</td>
                                    <td class="px-4 py-3 text-sm">{{ reading.fsr_met5 }}</td>
                                    <td class="px-4 py-3 text-sm">{{ reading.hr ?? 'N/A' }}</td>
                                    <td class="px-4 py-3 text-sm">{{ reading.skin_temp_c ?? 'N/A' }}</td>
                                    <td class="px-4 py-3 text-sm">{{ reading.battery_pct ?? 'N/A' }}%</td>
                                </tr>

                                <tr v-if="telemetry.length === 0">
                                    <td colspan="8" class="px-6 py-10 text-center text-gray-500">
                                        No historical readings available.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Gait Events -->
                <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                    <div class="p-6 border-b">
                        <h3 class="text-lg font-semibold text-gray-800">
                            Gait Events
                        </h3>
                    </div>

                    <div class="p-6">
                        <div v-if="events.length">
                            <div
                                v-for="event in events"
                                :key="event.id"
                                class="flex justify-between items-center border-b py-3 last:border-0"
                            >
                                <div>
                                    <p class="font-medium text-gray-800">
                                        {{ event.type }}
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        {{ formatDate(event.started_at) }}
                                    </p>
                                </div>

                                <span class="text-sm text-gray-600">
                                    {{ formatDuration(event.duration_ms) }}
                                </span>
                            </div>
                        </div>

                        <p v-else class="text-gray-500">
                            No gait events have been recorded for this session.
                        </p>
                    </div>
                </div>

                <p class="text-xs text-gray-400 mt-6">
                    Historical sensor data is for demonstration and monitoring.
                    Simulated readings are not clinical measurements.
                </p>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
