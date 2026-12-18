
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    alerts: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ status: 'all' }),
    },
});

const selectedFilter = ref(props.filters.status || 'all');

const changeFilter = (filter) => {
    selectedFilter.value = filter;

    router.get(
        route('alerts.index'),
        { status: filter },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

const acknowledge = (alert) => {
    if (alert.acknowledged_at) return;

    if (confirm('Are you sure you want to acknowledge this alert?')) {
        router.patch(
            route('alerts.acknowledge', alert.id),
            {},
            {
                preserveScroll: true,
            }
        );
    }
};

const formatDate = (date) => {
    if (!date) return 'N/A';

    return new Date(date).toLocaleString();
};

const severityClass = (severity) => {
    const classes = {
        critical: 'bg-red-100 text-red-800',
        high: 'bg-orange-100 text-orange-800',
        warning: 'bg-yellow-100 text-yellow-800',
        medium: 'bg-yellow-100 text-yellow-800',
        info: 'bg-blue-100 text-blue-800',
        low: 'bg-green-100 text-green-800',
    };

    return classes[severity] || 'bg-gray-100 text-gray-700';
};

const alertType = (type) => {
    const types = {
        fog: 'Freezing of Gait',
        low_battery: 'Low Battery',
        suspected_fall: 'Possible Fall',
    };

    return types[type] || type.replaceAll('_', ' ');
};

const totalAlerts = computed(() => props.alerts.total || 0);
</script>

<template>
    <Head title="Alerts" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                SMARTSTEP Alerts
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

                <!-- Summary -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Total Alerts</p>
                        <p class="mt-2 text-3xl font-bold text-gray-800">
                            {{ totalAlerts }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Unacknowledged</p>
                        <p class="mt-2 text-3xl font-bold text-orange-600">
                            {{ alerts.data.filter(a => !a.acknowledged_at).length }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Acknowledged</p>
                        <p class="mt-2 text-3xl font-bold text-green-700">
                            {{ alerts.data.filter(a => a.acknowledged_at).length }}
                        </p>
                    </div>
                </div>

                <!-- Filters -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">
                            Alert History
                        </h3>
                        <p class="text-sm text-gray-500">
                            Monitor and manage SMARTSTEP notifications.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="filter in [
                                { value: 'all', label: 'All' },
                                { value: 'unacknowledged', label: 'Unacknowledged' },
                                { value: 'acknowledged', label: 'Acknowledged' },
                            ]"
                            :key="filter.value"
                            @click="changeFilter(filter.value)"
                            class="rounded-lg px-4 py-2 text-sm font-medium transition"
                            :class="selectedFilter === filter.value
                                ? 'bg-green-800 text-white'
                                : 'border border-gray-200 bg-white text-gray-700 hover:bg-green-50'"
                        >
                            {{ filter.label }}
                        </button>
                    </div>
                </div>

                <!-- Alert List -->
                <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
                    <div
                        v-if="alerts.data.length === 0"
                        class="p-12 text-center"
                    >
                        <div class="text-4xl">🔔</div>
                        <h3 class="mt-3 text-lg font-semibold text-gray-800">
                            No alerts found
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            There are no alerts in this category yet.
                        </p>
                    </div>

                    <div v-else class="divide-y divide-gray-100">
                        <div
                            v-for="alert in alerts.data"
                            :key="alert.id"
                            class="p-5 transition hover:bg-gray-50"
                        >
                            <div class="flex flex-col justify-between gap-4 sm:flex-row">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h4 class="font-semibold capitalize text-gray-900">
                                            {{ alertType(alert.type) }}
                                        </h4>

                                        <span
                                            class="rounded-full px-3 py-1 text-xs font-semibold uppercase"
                                            :class="severityClass(alert.severity)"
                                        >
                                            {{ alert.severity }}
                                        </span>

                                        <span
                                            v-if="alert.acknowledged_at"
                                            class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800"
                                        >
                                            Acknowledged
                                        </span>

                                        <span
                                            v-else
                                            class="rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold text-orange-800"
                                        >
                                            Pending
                                        </span>
                                    </div>

                                    <p class="mt-2 text-sm text-gray-700">
                                        {{ alert.message }}
                                    </p>

                                    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-gray-500">
                                        <span>
                                            Session: {{ alert.gait_session?.id ?? 'N/A' }}
                                        </span>

                                        <span>
                                            Patient: {{ alert.gait_session?.patient?.name ?? 'N/A' }}
                                        </span>

                                        <span>
                                            Created: {{ formatDate(alert.created_at) }}
                                        </span>

                                        <span v-if="alert.acknowledged_by">
                                            Acknowledged by:
                                            {{ alert.acknowledged_by.name }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center">
                                    <button
                                        v-if="!alert.acknowledged_at"
                                        @click="acknowledge(alert)"
                                        class="rounded-lg bg-green-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-green-900"
                                    >
                                        Acknowledge
                                    </button>

                                    <span
                                        v-else
                                        class="text-sm font-medium text-green-700"
                                    >
                                        <span class="mr-1">✓</span>
                                        Completed
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <div
                    v-if="alerts.links && alerts.links.length > 3"
                    class="flex flex-wrap justify-center gap-2"
                >
                    <template
                        v-for="link in alerts.links"
                        :key="link.label"
                    >
                        <button
                            v-if="link.url"
                            @click="router.visit(link.url, {
                                preserveScroll: true,
                                preserveState: true,
                            })"
                            class="rounded-lg border px-3 py-2 text-sm"
                            :class="link.active
                                ? 'border-green-800 bg-green-800 text-white'
                                : 'border-gray-200 bg-white text-gray-700'"
                            v-html="link.label"
                        ></button>
                    </template>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
