
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({}),
    },
    recentSessions: {
        type: Array,
        default: () => [],
    },
    recentAlerts: {
        type: Array,
        default: () => [],
    },
    activity: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();

const user = computed(() => page.props.auth?.user ?? {});
const roles = computed(() => user.value?.roles ?? []);

const statCards = computed(() => [
    {
        label: 'Total Patients',
        value: props.stats.patients ?? 0,
        description: 'Registered patients',
        icon: '👥',
        color: 'bg-blue-50 text-blue-700',
    },
    {
        label: 'Total Devices',
        value: props.stats.devices ?? 0,
        description: 'Registered smart shoes',
        icon: '👟',
        color: 'bg-purple-50 text-purple-700',
    },
    {
        label: 'Connected Devices',
        value: props.stats.connectedDevices ?? 0,
        description: 'Seen in the last 5 minutes',
        icon: '📡',
        color: 'bg-green-50 text-green-700',
    },
    {
        label: 'Active Sessions',
        value: props.stats.activeSessions ?? 0,
        description: 'Currently ongoing',
        icon: '🚶',
        color: 'bg-orange-50 text-orange-700',
    },
    {
        label: "Today's Telemetry",
        value: props.stats.todayTelemetry ?? 0,
        description: 'Sensor readings recorded today',
        icon: '📊',
        color: 'bg-cyan-50 text-cyan-700',
    },
    {
        label: 'Unacknowledged Alerts',
        value: props.stats.unacknowledgedAlerts ?? 0,
        description: 'Alerts requiring attention',
        icon: '🔔',
        color: 'bg-red-50 text-red-700',
    },
]);

const activityMax = computed(() => {
    return Math.max(
        1,
        ...props.activity.map(item => Number(item.total) || 0)
    );
});

function barHeight(total) {
    const percentage = (Number(total) / activityMax.value) * 100;
    return `${Math.max(percentage, 4)}%`;
}

function formatDate(value) {
    if (!value) return 'Not available';

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) return 'Not available';

    return date.toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

function formatDateTime(value) {
    if (!value) return 'Not available';

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) return 'Not available';

    return date.toLocaleString(undefined, {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function formatActivityDate(value) {
    if (!value) return '';

    const date = new Date(`${value}T00:00:00`);

    if (Number.isNaN(date.getTime())) return value;

    return date.toLocaleDateString(undefined, {
        weekday: 'short',
        day: 'numeric',
    });
}

function severityClass(severity) {
    switch ((severity ?? '').toLowerCase()) {
        case 'critical':
            return 'bg-red-100 text-red-700';
        case 'high':
            return 'bg-orange-100 text-orange-700';
        case 'medium':
        case 'warning':
            return 'bg-yellow-100 text-yellow-700';
        default:
            return 'bg-blue-100 text-blue-700';
    }
}
</script>

<template>
    <Head title="BioStep Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-bold text-gray-800">
                    BioStep Dashboard
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Smart footwear monitoring and gait analysis
                </p>
            </div>
        </template>

        <div class="min-h-screen bg-gray-50 py-8">
            <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">

                <!-- Welcome section -->
                <section class="overflow-hidden rounded-2xl bg-gradient-to-r from-green-800 to-green-600 p-6 text-white shadow-lg">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <p class="text-sm text-green-100">
                                Welcome back,
                            </p>

                            <h1 class="mt-1 text-2xl font-bold">
                                {{ user.name || 'BioStep User' }}
                            </h1>

                            <p class="mt-2 text-sm text-green-100">
                                Monitor patient activity, smart-shoe devices,
                                gait sessions, and alerts from one place.
                            </p>
                        </div>

                        <div class="rounded-xl bg-white/10 px-5 py-3">
                            <p class="text-xs text-green-100">
                                Your role
                            </p>
                            <p class="mt-1 font-semibold capitalize">
                                {{ roles.length ? roles.join(', ') : 'User' }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Overview cards -->
                <section>
                    <div class="mb-4">
                        <h3 class="text-lg font-bold text-gray-800">
                            System Overview
                        </h3>
                        <p class="text-sm text-gray-500">
                            Current statistics from your BioStep system
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="card in statCards"
                            :key="card.label"
                            class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md"
                        >
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-500">
                                        {{ card.label }}
                                    </p>

                                    <p class="mt-2 text-3xl font-bold text-gray-800">
                                        {{ Number(card.value).toLocaleString() }}
                                    </p>
                                </div>

                                <div
                                    class="flex h-12 w-12 items-center justify-center rounded-xl text-2xl"
                                    :class="card.color"
                                >
                                    {{ card.icon }}
                                </div>
                            </div>

                            <p class="mt-3 text-xs text-gray-400">
                                {{ card.description }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Device health -->
                <section class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-gray-800">
                                Device Health
                            </h3>
                            <p class="text-sm text-gray-500">
                                Smart-shoe connection and battery overview
                            </p>
                        </div>

                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                            Live status
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="rounded-lg bg-gray-50 p-4">
                            <p class="text-sm text-gray-500">
                                Connected devices
                            </p>
                            <p class="mt-2 text-2xl font-bold text-green-700">
                                {{ stats.connectedDevices ?? 0 }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-4">
                            <p class="text-sm text-gray-500">
                                Total registered devices
                            </p>
                            <p class="mt-2 text-2xl font-bold text-gray-800">
                                {{ stats.devices ?? 0 }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-4">
                            <p class="text-sm text-gray-500">
                                Low battery devices
                            </p>
                            <p class="mt-2 text-2xl font-bold text-orange-600">
                                {{ stats.lowBatteryDevices ?? 0 }}
                            </p>
                            <p class="mt-1 text-xs text-gray-400">
                                Battery at or below 20%
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Activity chart -->
                <section class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="mb-6">
                        <h3 class="text-lg font-bold text-gray-800">
                            Seven-Day Sensor Activity
                        </h3>
                        <p class="text-sm text-gray-500">
                            Telemetry readings recorded each day
                        </p>
                    </div>

                    <div
                        v-if="activity.length"
                        class="flex h-56 items-end justify-around gap-3 border-b border-gray-200 px-2"
                    >
                        <div
                            v-for="item in activity"
                            :key="item.date"
                            class="flex h-full flex-1 flex-col items-center justify-end"
                        >
                            <span class="mb-2 text-xs font-semibold text-gray-600">
                                {{ Number(item.total).toLocaleString() }}
                            </span>

                            <div class="flex h-40 w-full items-end justify-center">
                                <div
                                    class="w-full max-w-12 rounded-t-lg bg-green-600 transition-all"
                                    :style="{ height: barHeight(item.total) }"
                                ></div>
                            </div>

                            <span class="mt-3 text-xs text-gray-500">
                                {{ formatActivityDate(item.date) }}
                            </span>
                        </div>
                    </div>

                    <div v-else class="rounded-lg bg-gray-50 p-8 text-center">
                        <p class="text-sm text-gray-500">
                            No sensor activity recorded yet.
                        </p>
                    </div>
                </section>

                <!-- Recent gait sessions -->
                <section class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-lg font-bold text-gray-800">
                                Recent Gait Sessions
                            </h3>
                            <p class="text-sm text-gray-500">
                                Latest patient monitoring sessions
                            </p>
                        </div>

                        <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">
                            {{ recentSessions.length }} recent records
                        </span>
                    </div>

                    <div v-if="recentSessions.length" class="space-y-3">
                        <div
                            v-for="session in recentSessions"
                            :key="session.id"
                            class="rounded-lg border border-gray-100 p-4 transition hover:bg-gray-50"
                        >
                            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                <div>
                                    <p class="font-semibold text-gray-800">
                                        {{ session.patient?.name || 'Unknown patient' }}
                                    </p>

                                    <p class="mt-1 text-xs text-gray-500">
                                        Patient code:
                                        {{ session.patient?.code || 'N/A' }}
                                    </p>

                                    <p class="mt-2 text-sm text-gray-600">
                                        Session type:
                                        <span class="font-medium">
                                            {{ session.type || 'General monitoring' }}
                                        </span>
                                    </p>
                                </div>

                                <div class="text-sm sm:text-right">
                                    <p class="font-medium text-gray-700">
                                        {{ formatDateTime(session.started_at) }}
                                    </p>

                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ session.telemetry_count ?? 0 }}
                                        sensor readings
                                    </p>

                                    <span
                                        class="mt-2 inline-block rounded-full px-3 py-1 text-xs font-semibold"
                                        :class="session.ended_at
                                            ? 'bg-gray-100 text-gray-600'
                                            : 'bg-green-100 text-green-700'"
                                    >
                                        {{ session.ended_at ? 'Completed' : 'Active' }}
                                    </span>
                                </div>
                            </div>

                            <div class="mt-3 border-t border-gray-100 pt-3 text-xs text-gray-500">
                                Left device:
                                {{ session.left_device?.serial || 'Not assigned' }}
                                <span class="mx-2">|</span>
                                Right device:
                                {{ session.right_device?.serial || 'Not assigned' }}
                            </div>
                        </div>
                    </div>

                    <div v-else class="rounded-lg bg-gray-50 p-8 text-center">
                        <p class="text-sm text-gray-500">
                            No gait sessions have been recorded yet.
                        </p>
                    </div>
                </section>

                <!-- Recent alerts -->
                <section class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="mb-5">
                        <h3 class="text-lg font-bold text-gray-800">
                            Recent Alerts
                        </h3>
                        <p class="text-sm text-gray-500">
                            Latest system notifications and warnings
                        </p>
                    </div>

                    <div v-if="recentAlerts.length" class="space-y-3">
                        <div
                            v-for="alert in recentAlerts"
                            :key="alert.id"
                            class="flex flex-col justify-between gap-3 rounded-lg border border-gray-100 p-4 sm:flex-row sm:items-center"
                        >
                            <div class="flex items-start gap-3">
                                <div class="mt-1 text-xl">
                                    🔔
                                </div>

                                <div>
                                    <p class="font-semibold text-gray-800">
                                        {{ alert.message || 'System alert' }}
                                    </p>

                                    <p class="mt-1 text-xs text-gray-500">
                                        Patient:
                                        {{ alert.gait_session?.patient?.name || 'Not specified' }}
                                    </p>

                                    <p class="mt-1 text-xs text-gray-400">
                                        {{ formatDateTime(alert.created_at) }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-full px-3 py-1 text-xs font-semibold capitalize"
                                    :class="severityClass(alert.severity)"
                                >
                                    {{ alert.severity || 'Info' }}
                                </span>

                                <span
                                    class="rounded-full px-3 py-1 text-xs font-semibold"
                                    :class="alert.acknowledged_at
                                        ? 'bg-green-100 text-green-700'
                                        : 'bg-orange-100 text-orange-700'"
                                >
                                    {{ alert.acknowledged_at ? 'Acknowledged' : 'Pending' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div v-else class="rounded-lg bg-gray-50 p-8 text-center">
                        <p class="text-sm text-gray-500">
                            No alerts have been recorded.
                        </p>
                    </div>
                </section>

                <!-- Quick navigation -->
                <section class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-gray-800">
                        Quick Access
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Navigate to patient management
                    </p>

                    <div class="mt-4">
                        <Link
                            href="/patients"
                            class="inline-flex items-center rounded-lg bg-green-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-green-800"
                        >
                            View Patients →
                        </Link>
                    </div>
                </section>

                <footer class="pb-4 text-center text-xs text-gray-400">
                    BioStep Smart Shoe Monitoring System
                </footer>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
