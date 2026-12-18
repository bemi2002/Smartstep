<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    notifications: { type: Object, required: true },
    filters: { type: Object, default: () => ({ status: 'all', search: '' }) },
    summary: { type: Object, default: () => ({ total: 0, queued: 0, sent: 0, failed: 0, skipped: 0 }) },
});

const selectedStatus = ref(props.filters.status || 'all');
const search = ref(props.filters.search || '');
let searchTimer = null;

const applyFilters = (extra = {}) => {
    router.get(route('sms-notifications.index'), {
        status: selectedStatus.value,
        search: search.value || undefined,
        ...extra,
    }, { preserveState: true, preserveScroll: true, replace: true });
};

const changeStatus = (status) => {
    selectedStatus.value = status;
    applyFilters();
};

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(), 300);
});

const formatDate = (date) => {
    if (!date) return 'N/A';
    const d = new Date(date);
    return Number.isNaN(d.getTime()) ? date : d.toLocaleString();
};

const statusClass = (status) => {
    const classes = {
        queued: 'bg-amber-100 text-amber-800',
        sent: 'bg-green-100 text-green-800',
        failed: 'bg-red-100 text-red-800',
        skipped: 'bg-gray-100 text-gray-700',
        pending: 'bg-blue-100 text-blue-800',
    };
    return classes[status] || 'bg-gray-100 text-gray-700';
};

const statusLabel = (status) => {
    const labels = { queued: 'Queued', sent: 'Sent', failed: 'Failed', skipped: 'Skipped', pending: 'Pending' };
    return labels[status] || (status || 'Unknown');
};
</script>

<template>
    <Head title="Emergency SMS Notifications" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Emergency SMS Notifications
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    <span class="font-semibold">Read-only history.</span>
                    This page shows recorded SMS notification outcomes. It does not send, retry, or modify notifications.
                </div>

                <!-- Summary cards -->
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                    <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Total</p>
                        <p class="mt-2 text-3xl font-bold text-gray-800">{{ summary.total }}</p>
                    </div>
                    <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Queued</p>
                        <p class="mt-2 text-3xl font-bold text-amber-600">{{ summary.queued }}</p>
                    </div>
                    <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Sent</p>
                        <p class="mt-2 text-3xl font-bold text-green-700">{{ summary.sent }}</p>
                    </div>
                    <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Failed</p>
                        <p class="mt-2 text-3xl font-bold text-red-600">{{ summary.failed }}</p>
                    </div>
                    <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Skipped</p>
                        <p class="mt-2 text-3xl font-bold text-gray-600">{{ summary.skipped }}</p>
                    </div>
                </div>

                <!-- Filters -->
                <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Notification History</h3>
                        <p class="text-sm text-gray-500">Emergency fall SMS records for authorized clinical review.</p>
                    </div>

                    <div class="flex w-full flex-col gap-3 sm:flex-row lg:w-auto">
                        <div class="w-full sm:w-72">
                            <label class="mb-1 block text-xs font-medium text-gray-600">Search</label>
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Patient name, code, or phone..."
                                class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700"
                            />
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="s in [
                            { value: 'all', label: 'All' },
                            { value: 'queued', label: 'Queued' },
                            { value: 'sent', label: 'Sent' },
                            { value: 'failed', label: 'Failed' },
                            { value: 'skipped', label: 'Skipped' },
                            { value: 'pending', label: 'Pending' },
                        ]"
                        :key="s.value"
                        @click="changeStatus(s.value)"
                        class="rounded-lg px-4 py-2 text-sm font-medium transition"
                        :class="selectedStatus === s.value
                            ? 'bg-green-800 text-white'
                            : 'border border-gray-200 bg-white text-gray-700 hover:bg-green-50'"
                    >
                        {{ s.label }}
                    </button>
                </div>

                <!-- Table -->
                <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
                    <div v-if="notifications.data.length === 0" class="p-12 text-center">
                        <div class="text-4xl">&#128276;</div>
                        <h3 class="mt-3 text-lg font-semibold text-gray-800">No notifications found</h3>
                        <p class="mt-1 text-sm text-gray-500">No SMS notification records match the current filters.</p>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-sm">
                            <thead class="bg-green-50">
                                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-green-900">
                                    <th class="px-4 py-3">ID</th>
                                    <th class="px-4 py-3">Patient</th>
                                    <th class="px-4 py-3">Code</th>
                                    <th class="px-4 py-3">Recipient Phone</th>
                                    <th class="px-4 py-3">Fall Event Time</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3">Provider Message ID</th>
                                    <th class="px-4 py-3">Error</th>
                                    <th class="px-4 py-3">Created</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="n in notifications.data" :key="n.id" class="hover:bg-gray-50">
                                    <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900">#{{ n.id }}</td>
                                    <td class="px-4 py-3 text-gray-800">{{ n.event?.gait_session?.patient?.name ?? 'N/A' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ n.event?.gait_session?.patient?.code ?? 'N/A' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ n.recipient_phone }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ formatDate(n.event?.started_at) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="statusClass(n.status)">
                                                {{ statusLabel(n.status) }}
                                            </span>
                                            <span
                                                v-if="n.provider_message_id === 'SMARTSTEP-LOCAL-TEST'"
                                                class="rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-800"
                                                title="Local development test record. No SMS was sent."
                                            >
                                                LOCAL TEST
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600">
                                        <span class="break-all">{{ n.provider_message_id || '—' }}</span>
                                    </td>
                                    <td class="max-w-xs px-4 py-3 text-xs text-red-700">
                                        <span class="line-clamp-2 break-words" :title="n.error_message || ''">{{ n.error_message || '—' }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ formatDate(n.created_at) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="notifications.links && notifications.links.length > 3" class="flex flex-wrap justify-center gap-2">
                    <template v-for="link in notifications.links" :key="link.label">
                        <button
                            v-if="link.url"
                            @click="router.visit(link.url, { preserveScroll: true, preserveState: true })"
                            class="rounded-lg border px-3 py-2 text-sm"
                            :class="link.active ? 'border-green-800 bg-green-800 text-white' : 'border-gray-200 bg-white text-gray-700'"
                            v-html="link.label"
                        ></button>
                    </template>
                </div>

                <p class="text-xs text-gray-500">Showing page results only (paginated). "Queued" means the provider accepted the message; it is not confirmation of delivery.</p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
