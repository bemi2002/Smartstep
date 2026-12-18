
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    sessions: {
        type: Array,
        default: () => [],
    },
});

const deleteSession = (id) => {
    if (confirm('Are you sure you want to delete this gait session?')) {
        router.delete(route('gait-sessions.destroy', id));
    }
};
</script>

<template>
    <Head title="Gait Sessions" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-green-50 py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

                <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 class="text-3xl font-bold text-green-900">
                            Gait Sessions
                        </h1>
                        <p class="mt-2 text-sm text-gray-600">
                            Manage patient gait monitoring and rehabilitation sessions.
                        </p>
                    </div>

                    <Link
                        :href="route('gait-sessions.create')"
                        class="rounded-lg bg-green-700 px-5 py-3 text-sm font-semibold text-white shadow hover:bg-green-800"
                    >
                        + Start New Session
                    </Link>
                </div>

                <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Total Sessions</p>
                        <p class="mt-2 text-3xl font-bold text-green-800">
                            {{ sessions.length }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Active Sessions</p>
                        <p class="mt-2 text-3xl font-bold text-blue-700">
                            {{ sessions.filter(session => !session.ended_at).length }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Completed Sessions</p>
                        <p class="mt-2 text-3xl font-bold text-gray-700">
                            {{ sessions.filter(session => session.ended_at).length }}
                        </p>
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl bg-white shadow-sm">
                    <div class="border-b border-gray-100 px-6 py-5">
                        <h2 class="text-lg font-semibold text-green-900">
                            All Gait Sessions
                        </h2>
                    </div>

                    <div v-if="sessions.length" class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-green-100 text-green-900">
                                <tr>
                                    <th class="px-6 py-4">Patient</th>
                                    <th class="px-6 py-4">Session Type</th>
                                    <th class="px-6 py-4">Left Device</th>
                                    <th class="px-6 py-4">Right Device</th>
                                    <th class="px-6 py-4">Started At</th>
                                    <th class="px-6 py-4">Status</th>
                                    <th class="px-6 py-4">Actions</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                <tr
                                    v-for="session in sessions"
                                    :key="session.id"
                                    class="hover:bg-green-50"
                                >
                                    <td class="px-6 py-4 font-medium text-gray-900">
                                        {{ session.patient?.name ?? 'Unknown Patient' }}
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
                                        <span
                                            :class="session.ended_at
                                                ? 'bg-gray-100 text-gray-700'
                                                : 'bg-green-100 text-green-800'"
                                            class="rounded-full px-3 py-1 text-xs font-semibold"
                                        >
                                            {{ session.ended_at ? 'Completed' : 'Active' }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <Link
                                                :href="route('gait-sessions.show', session.id)"
                                                class="font-semibold text-green-700 hover:text-green-900"
                                            >
                                                View
                                            </Link>

                                            <button
                                                @click="deleteSession(session.id)"
                                                class="font-semibold text-red-600 hover:text-red-800"
                                            >
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="px-6 py-16 text-center">
                        <div class="mb-4 text-5xl">👟</div>
                        <h3 class="text-lg font-semibold text-gray-800">
                            No gait sessions yet
                        </h3>
                        <p class="mt-2 text-sm text-gray-500">
                            Start a new session to begin monitoring patient gait activity.
                        </p>
                        <Link
                            :href="route('gait-sessions.create')"
                            class="mt-5 inline-block rounded-lg bg-green-700 px-5 py-3 text-sm font-semibold text-white hover:bg-green-800"
                        >
                            Start First Session
                        </Link>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
