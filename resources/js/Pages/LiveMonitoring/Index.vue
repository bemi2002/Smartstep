
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    activeSessions: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="Live Gait Monitoring" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-green-50 py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-green-900">
                        Live Gait Monitoring
                    </h1>
                    <p class="mt-2 text-gray-600">
                        Monitor active SMARTSTEP rehabilitation sessions and smart shoe devices.
                    </p>
                </div>

                <!-- Summary -->
                <div class="mb-8 grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div class="rounded-xl bg-white p-6 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">
                            Active Sessions
                        </p>
                        <p class="mt-2 text-3xl font-bold text-green-700">
                            {{ activeSessions.length }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-6 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">
                            Connected Patients
                        </p>
                        <p class="mt-2 text-3xl font-bold text-blue-700">
                            {{ activeSessions.filter(s => s.patient).length }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-6 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">
                            Monitoring Status
                        </p>
                        <p class="mt-2 text-xl font-bold text-green-700">
                            {{ activeSessions.length ? 'Sessions Available' : 'Waiting for Sessions' }}
                        </p>
                    </div>
                </div>

                <!-- Active Sessions -->
                <div class="overflow-hidden rounded-xl bg-white shadow-sm">
                    <div class="flex flex-col justify-between gap-3 border-b border-gray-100 px-6 py-5 sm:flex-row sm:items-center">
                        <div>
                            <h2 class="text-lg font-bold text-green-900">
                                Active Gait Sessions
                            </h2>
                            <p class="mt-1 text-sm text-gray-500">
                                Select a session to open its monitoring dashboard.
                            </p>
                        </div>

                        <Link
                            :href="route('gait-sessions.index')"
                            class="w-fit rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800"
                        >
                            View All Sessions
                        </Link>
                    </div>

                    <div v-if="activeSessions.length" class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-green-100 text-green-900">
                                <tr>
                                    <th class="px-6 py-4">Patient</th>
                                    <th class="px-6 py-4">Session Type</th>
                                    <th class="px-6 py-4">Left Device</th>
                                    <th class="px-6 py-4">Right Device</th>
                                    <th class="px-6 py-4">Started At</th>
                                    <th class="px-6 py-4">Status</th>
                                    <th class="px-6 py-4">Action</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                <tr
                                    v-for="session in activeSessions"
                                    :key="session.id"
                                    class="hover:bg-green-50"
                                >
                                    <td class="px-6 py-4 font-semibold text-gray-900">
                                        {{ session.patient?.name ?? 'Unknown' }}
                                    </td>

                                    <td class="px-6 py-4 text-gray-600">
                                        {{ session.type ?? 'General' }}
                                    </td>

                                    <td class="px-6 py-4 text-gray-600">
                                        {{ session.left_device?.serial ?? 'Not assigned' }}
                                    </td>

                                    <td class="px-6 py-4 text-gray-600">
                                        {{ session.right_device?.serial ?? 'Not assigned' }}
                                    </td>

                                    <td class="px-6 py-4 text-gray-600">
                                        {{ new Date(session.started_at).toLocaleString() }}
                                    </td>

                                    <td class="px-6 py-4">
                                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">
                                            Active
                                        </span>
                                    </td>

                                    <td class="px-6 py-4">
                                        <Link
                                            :href="route('live-monitoring.show', session.id)"
                                            class="font-semibold text-green-700 hover:text-green-900"
                                        >
                                            Monitor →
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Empty State -->
                    <div v-else class="px-6 py-16 text-center">
                        <div class="text-5xl">👟</div>

                        <h3 class="mt-4 text-lg font-bold text-gray-800">
                            No Active Sessions
                        </h3>

                        <p class="mt-2 text-sm text-gray-500">
                            Start a gait session before opening live monitoring.
                        </p>

                        <Link
                            :href="route('gait-sessions.create')"
                            class="mt-5 inline-block rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800"
                        >
                            Start New Session
                        </Link>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
