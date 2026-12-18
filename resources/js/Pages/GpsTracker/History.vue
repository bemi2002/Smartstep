
<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';

const props = defineProps({
    sessions: {
        type: Array,
        default: () => [],
    },
});

const totalJourneys = computed(() => props.sessions.length);

const completedJourneys = computed(() =>
    props.sessions.filter(session => session.ended_at).length
);

const activeJourneys = computed(() =>
    props.sessions.filter(session => !session.ended_at).length
);

function formatDate(date) {
    if (!date) return 'Not available';

    const parsed = new Date(date);

    if (Number.isNaN(parsed.getTime())) return 'Not available';

    return parsed.toLocaleString();
}

function duration(start, end) {
    if (!start) return 'N/A';

    const startTime = new Date(start);
    const endTime = end ? new Date(end) : new Date();

    if (Number.isNaN(startTime.getTime())) return 'N/A';

    const minutes = Math.max(
        0,
        Math.floor((endTime - startTime) / 60000)
    );

    if (minutes < 60) return `${minutes} min`;

    const hours = Math.floor(minutes / 60);
    const remainingMinutes = minutes % 60;

    return `${hours} hr ${remainingMinutes} min`;
}

function refreshHistory() {
    router.reload({
        only: ['sessions'],
    });
}
</script>

<template>
    <div class="min-h-screen bg-gray-50 p-4 sm:p-6">
        <div class="mx-auto max-w-7xl">

            <!-- Header -->
            <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800 sm:text-3xl">
                        GPS Location History
                    </h1>

                    <p class="mt-2 text-gray-500">
                        View all recorded patient GPS journeys.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button
                        @click="refreshHistory"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-semibold text-gray-700 hover:bg-gray-100"
                    >
                        Refresh History
                    </button>

                    <Link
                        :href="route('gps-tracker.index')"
                        class="rounded-lg bg-green-700 px-5 py-3 font-semibold text-white hover:bg-green-800"
                    >
                        Back to GPS Tracker
                    </Link>
                </div>
            </div>

            <!-- Statistics -->
            <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Total Journeys</p>
                    <p class="mt-2 text-3xl font-bold text-gray-800">
                        {{ totalJourneys }}
                    </p>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Completed Journeys</p>
                    <p class="mt-2 text-3xl font-bold text-green-700">
                        {{ completedJourneys }}
                    </p>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Active Journeys</p>
                    <p class="mt-2 text-3xl font-bold text-blue-700">
                        {{ activeJourneys }}
                    </p>
                </div>

            </div>

            <!-- Journey Table -->
            <div class="overflow-hidden rounded-xl border bg-white shadow-sm">

                <div class="flex flex-wrap items-center justify-between gap-3 border-b px-6 py-5">
                    <div>
                        <h2 class="text-lg font-bold text-gray-800">
                            Recorded Journeys
                        </h2>

                        <p class="mt-1 text-xs text-gray-500">
                            {{ totalJourneys }} journey(s) recorded
                        </p>
                    </div>
                </div>

                <div v-if="sessions.length" class="overflow-x-auto">

                    <table class="w-full text-left text-sm">

                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-6 py-4">Journey ID</th>
                                <th class="px-6 py-4">Patient</th>
                                <th class="px-6 py-4">Start Time</th>
                                <th class="px-6 py-4">Duration</th>
                                <th class="px-6 py-4">GPS Points</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Action</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">

                            <tr
                                v-for="session in sessions"
                                :key="session.id"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-6 py-4 font-semibold text-gray-700">
                                    #{{ session.id }}
                                </td>

                                <td class="px-6 py-4">
                                    <p class="font-semibold text-gray-800">
                                        {{ session.patient?.name || 'Unknown patient' }}
                                    </p>

                                    <p class="text-xs text-gray-500">
                                        {{ session.patient?.code || 'No patient code' }}
                                    </p>
                                </td>

                                <td class="px-6 py-4 text-gray-600">
                                    {{ formatDate(session.started_at) }}
                                </td>

                                <td class="px-6 py-4 text-gray-600">
                                    {{ duration(session.started_at, session.ended_at) }}
                                </td>

                                <td class="px-6 py-4">
                                    <span class="font-semibold text-gray-700">
                                        {{ session.gps_points_count ?? 0 }}
                                    </span>
                                    <span class="text-xs text-gray-400">
                                        points
                                    </span>
                                </td>

                                <td class="px-6 py-4">
                                    <span
                                        :class="session.ended_at
                                            ? 'bg-green-100 text-green-700'
                                            : 'bg-blue-100 text-blue-700'"
                                        class="rounded-full px-3 py-1 text-xs font-semibold"
                                    >
                                        {{ session.ended_at ? 'Completed' : 'Active' }}
                                    </span>
                                </td>

                                <td class="px-6 py-4">
                                    <Link
                                        :href="route('gps-history.show', session.id)"
                                        class="font-semibold text-green-700 hover:underline"
                                    >
                                        View Journey →
                                    </Link>
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <div v-else class="px-6 py-16 text-center">

                    <div class="mb-4 text-5xl">📍</div>

                    <h3 class="text-lg font-semibold text-gray-800">
                        No GPS journeys yet
                    </h3>

                    <p class="mt-2 text-sm text-gray-500">
                        Start recording a GPS journey and it will appear here.
                    </p>

                    <Link
                        :href="route('gps-tracker.index')"
                        class="mt-5 inline-block rounded-lg bg-green-700 px-5 py-3 font-semibold text-white hover:bg-green-800"
                    >
                        Start GPS Tracking
                    </Link>

                </div>
            </div>

        </div>
    </div>
</template>
