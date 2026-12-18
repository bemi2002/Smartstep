
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    sessions: {
        type: Object,
        required: true,
    },
});

const formatDate = (date) => {
    if (!date) return 'Not available';

    return new Date(date).toLocaleString();
};
</script>

<template>
    <Head title="Historical Gait Data" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold text-gray-800">
                    Historical Gait Data
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Review previously recorded SMARTSTEP gait sessions.
                </p>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                <!-- Summary -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800">
                        Session History
                    </h3>

                    <p class="text-sm text-gray-500 mt-1">
                        Browse saved sensor readings and gait activity.
                    </p>
                </div>

                <!-- Sessions Table -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">
                                        Session
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">
                                        Patient
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">
                                        Started At
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">
                                        Status
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">
                                        Readings
                                    </th>
                                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase">
                                        Action
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200">
                                <tr
                                    v-for="session in sessions.data"
                                    :key="session.id"
                                    class="hover:bg-gray-50"
                                >
                                    <td class="px-6 py-4 font-medium text-gray-800">
                                        #{{ session.id }}
                                    </td>

                                    <td class="px-6 py-4 text-gray-700">
                                        {{ session.patient?.name || 'Unknown patient' }}
                                    </td>

                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        {{ formatDate(session.started_at) }}
                                    </td>

                                    <td class="px-6 py-4">
                                        <span
                                            :class="session.ended_at
                                                ? 'bg-gray-100 text-gray-700'
                                                : 'bg-green-100 text-green-700'"
                                            class="px-3 py-1 rounded-full text-xs font-medium"
                                        >
                                            {{ session.ended_at ? 'Completed' : 'Active' }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-gray-700">
                                        {{ session.telemetry_count }}
                                    </td>

                                    <td class="px-6 py-4 text-right">
                                        <Link
                                            :href="route('historical-data.show', session.id)"
                                            class="text-green-700 hover:text-green-900 font-semibold text-sm"
                                        >
                                            View Details →
                                        </Link>
                                    </td>
                                </tr>

                                <tr v-if="sessions.data.length === 0">
                                    <td colspan="6" class="px-6 py-12 text-center">
                                        <p class="text-gray-500 font-medium">
                                            No historical sessions found.
                                        </p>
                                        <p class="text-sm text-gray-400 mt-1">
                                            Start a gait session to begin collecting data.
                                        </p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="sessions.links && sessions.links.length > 3"
                        class="flex flex-wrap justify-center gap-2 p-5 border-t"
                    >
                        <template
                            v-for="(link, index) in sessions.links"
                            :key="index"
                        >
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                v-html="link.label"
                                class="px-3 py-2 text-sm rounded-lg border"
                                :class="link.active
                                    ? 'bg-green-700 text-white border-green-700'
                                    : 'bg-white text-gray-700 hover:bg-gray-50'"
                            />

                            <span
                                v-else
                                v-html="link.label"
                                class="px-3 py-2 text-sm rounded-lg border text-gray-400"
                            />
                        </template>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
