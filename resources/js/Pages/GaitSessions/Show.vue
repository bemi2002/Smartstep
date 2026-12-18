
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    session: {
        type: Object,
        required: true,
    },
});

const formatDate = (date) => {
    if (!date) return 'Not available';

    return new Date(date).toLocaleString();
};

const endSession = (sessionId) => {
    if (confirm('Are you sure you want to end this gait session?')) {
        router.post(route('gait-sessions.end', sessionId));
    }
};
</script>

<template>
    <Head title="Gait Session Details" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-green-50 py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

                <div class="mb-8">
                    <Link
                        :href="route('gait-sessions.index')"
                        class="text-sm font-semibold text-green-700 hover:text-green-900"
                    >
                        ← Back to Gait Sessions
                    </Link>

                    <div class="mt-4 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <h1 class="text-3xl font-bold text-green-900">
                                Gait Session #{{ session.id }}
                            </h1>
                            <p class="mt-2 text-sm text-gray-600">
                                Patient gait monitoring and rehabilitation session details.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <span
                                :class="session.ended_at
                                    ? 'bg-gray-100 text-gray-700'
                                    : 'bg-green-100 text-green-800'"
                                class="w-fit rounded-full px-4 py-2 text-sm font-semibold"
                            >
                                {{ session.ended_at ? 'Completed' : 'Active' }}
                            </span>

                            <button
                                v-if="!session.ended_at"
                                @click="endSession(session.id)"
                                type="button"
                                class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700"
                            >
                                End Session
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Patient Information -->
                <div class="mb-6 rounded-xl bg-white p-6 shadow-sm">
                    <h2 class="mb-5 text-lg font-bold text-green-900">
                        Patient Information
                    </h2>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <div>
                            <p class="text-sm text-gray-500">Patient Name</p>
                            <p class="mt-1 font-semibold text-gray-900">
                                {{ session.patient?.name ?? 'Unknown' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">Patient Code</p>
                            <p class="mt-1 font-semibold text-gray-900">
                                {{ session.patient?.code ?? 'Not available' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">Session Type</p>
                            <p class="mt-1 font-semibold text-gray-900">
                                {{ session.type ?? 'General' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Session Information -->
                <div class="mb-6 rounded-xl bg-white p-6 shadow-sm">
                    <h2 class="mb-5 text-lg font-bold text-green-900">
                        Session Information
                    </h2>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <div>
                            <p class="text-sm text-gray-500">Started At</p>
                            <p class="mt-1 font-semibold text-gray-900">
                                {{ formatDate(session.started_at) }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">Ended At</p>
                            <p class="mt-1 font-semibold text-gray-900">
                                {{ formatDate(session.ended_at) }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">Duration</p>
                            <p class="mt-1 font-semibold text-gray-900">
                                {{ session.ended_at ? 'Completed' : 'In progress' }}
                            </p>
                        </div>
                    </div>

                    <div v-if="session.notes" class="mt-5 border-t border-gray-100 pt-5">
                        <p class="text-sm text-gray-500">Session Notes</p>
                        <p class="mt-2 text-gray-800">{{ session.notes }}</p>
                    </div>
                </div>

                <!-- Device Information -->
                <div class="mb-6 rounded-xl bg-white p-6 shadow-sm">
                    <h2 class="mb-5 text-lg font-bold text-green-900">
                        Smart Shoe Devices
                    </h2>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div class="rounded-lg bg-green-50 p-5">
                            <p class="text-sm font-medium text-gray-500">
                                Left Shoe
                            </p>
                            <p class="mt-2 text-lg font-bold text-green-900">
                                {{ session.left_device?.serial ?? 'Not assigned' }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-green-50 p-5">
                            <p class="text-sm font-medium text-gray-500">
                                Right Shoe
                            </p>
                            <p class="mt-2 text-lg font-bold text-green-900">
                                {{ session.right_device?.serial ?? 'Not assigned' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Activity Summary -->
                <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Telemetry Records</p>
                        <p class="mt-2 text-3xl font-bold text-green-800">
                            {{ session.telemetry?.length ?? 0 }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Gait Events</p>
                        <p class="mt-2 text-3xl font-bold text-blue-700">
                            {{ session.events?.length ?? 0 }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">GPS Points</p>
                        <p class="mt-2 text-3xl font-bold text-purple-700">
                            {{ session.gps_points?.length ?? 0 }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Alerts</p>
                        <p class="mt-2 text-3xl font-bold text-red-600">
                            {{ session.alerts?.length ?? 0 }}
                        </p>
                    </div>
                </div>

                <!-- Gait Events -->
                <div class="mb-6 overflow-hidden rounded-xl bg-white shadow-sm">
                    <div class="border-b border-gray-100 px-6 py-5">
                        <h2 class="text-lg font-bold text-green-900">Gait Events</h2>
                    </div>

                    <div v-if="session.events?.length" class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-green-100 text-green-900">
                                <tr>
                                    <th class="px-6 py-4">Event Type</th>
                                    <th class="px-6 py-4">Started At</th>
                                    <th class="px-6 py-4">Duration (ms)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="event in session.events" :key="event.id">
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ event.type }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ formatDate(event.started_at) }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ event.duration_ms ?? '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <p v-else class="px-6 py-10 text-center text-sm text-gray-500">
                        No gait events recorded yet.
                    </p>
                </div>

                <!-- Alerts -->
                <div class="mb-6 overflow-hidden rounded-xl bg-white shadow-sm">
                    <div class="border-b border-gray-100 px-6 py-5">
                        <h2 class="text-lg font-bold text-green-900">Session Alerts</h2>
                    </div>

                    <div v-if="session.alerts?.length" class="divide-y divide-gray-100">
                        <div
                            v-for="alert in session.alerts"
                            :key="alert.id"
                            class="flex flex-col justify-between gap-2 px-6 py-4 sm:flex-row"
                        >
                            <div>
                                <p class="font-semibold text-gray-900">{{ alert.type }}</p>
                                <p class="mt-1 text-sm text-gray-600">{{ alert.message }}</p>
                            </div>
                            <span class="h-fit rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                {{ alert.severity }}
                            </span>
                        </div>
                    </div>

                    <p v-else class="px-6 py-10 text-center text-sm text-gray-500">
                        No alerts recorded for this session.
                    </p>
                </div>

                <!-- Telemetry Preview -->
                <div class="mb-6 overflow-hidden rounded-xl bg-white shadow-sm">
                    <div class="border-b border-gray-100 px-6 py-5">
                        <h2 class="text-lg font-bold text-green-900">Recent Telemetry</h2>
                    </div>

                    <div v-if="session.telemetry?.length" class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-green-100 text-green-900">
                                <tr>
                                    <th class="px-6 py-4">Recorded At</th>
                                    <th class="px-6 py-4">Heel Pressure</th>
                                    <th class="px-6 py-4">Toe Pressure</th>
                                    <th class="px-6 py-4">Heart Rate</th>
                                    <th class="px-6 py-4">Temperature</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr
                                    v-for="record in session.telemetry.slice(0, 10)"
                                    :key="record.id"
                                >
                                    <td class="px-6 py-4 text-gray-600">{{ formatDate(record.recorded_at) }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ record.fsr_heel ?? '-' }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ record.fsr_toe ?? '-' }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ record.hr ?? '-' }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ record.skin_temp_c ?? '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <p v-else class="px-6 py-10 text-center text-sm text-gray-500">
                        No telemetry data recorded yet.
                    </p>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
