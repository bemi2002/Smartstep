<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    notifications: { type: Object, required: true },
    filters: { type: Object, default: () => ({ status: 'all', search: '' }) },
    summary: { type: Object, default: () => ({ total: 0, queued: 0, sent: 0, failed: 0, skipped: 0 }) },
});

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
        queued: isDark.value ? 'bg-amber-500/20 text-amber-300 border border-amber-400/40' : 'bg-amber-100 text-amber-800 border border-amber-200',
        sent: isDark.value ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/40' : 'bg-green-100 text-green-800 border border-green-200',
        failed: isDark.value ? 'bg-red-500/20 text-red-300 border border-red-400/40' : 'bg-red-100 text-red-800 border border-red-200',
        skipped: isDark.value ? 'bg-slate-500/20 text-slate-300 border border-slate-500/30' : 'bg-gray-100 text-gray-700 border border-gray-200',
        pending: isDark.value ? 'bg-sky-500/20 text-sky-300 border border-sky-400/40' : 'bg-blue-100 text-blue-800 border border-blue-200',
    };
    return classes[status] || (isDark.value
        ? 'bg-slate-500/20 text-slate-300 border border-slate-500/30'
        : 'bg-gray-100 text-gray-700 border border-gray-200');
};

const statusLabel = (status) => {
    const labels = { queued: 'Queued', sent: 'Sent', failed: 'Failed', skipped: 'Skipped', pending: 'Pending' };
    return labels[status] || (status || 'Unknown');
};

const statusIconClass = (status) => {
    const classes = {
        queued: 'text-amber-400',
        sent: 'text-emerald-400',
        failed: 'text-red-400',
        skipped: 'text-slate-400',
        pending: 'text-sky-400',
    };
    return classes[status] || 'text-slate-400';
};

const pageLabel = (label) =>
    label.replace('&laquo;', '<<').replace('&raquo;', '>>').replace(/<[^>]*>/g, '').trim();
</script>

<template>
    <Head title="Emergency SMS Notifications" />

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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Notifications</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">Emergency SMS Notifications</h2>
                    <p class="mt-1 text-sm text-sky-100/90">
                        Emergency fall SMS records for authorized clinical review.
                    </p>
                </div>

                <span class="rounded-full bg-white/20 border border-white/40 px-4 py-2 text-xs font-bold uppercase tracking-wider text-white">
                    Read-only history
                </span>
            </div>

            <!-- Read-only Warning -->
            <div class="rounded-xl border border-amber-400/40 bg-amber-500/15 p-4 text-sm text-amber-300">
                <span class="font-bold">Read-only history.</span>
                This page shows recorded SMS notification outcomes. It does not send, retry, or modify notifications.
            </div>

            <!-- Summary cards -->
            <div class="grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-5">
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Total</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ summary.total }}</p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Queued</p>
                    <p class="mt-2 text-3xl font-extrabold text-amber-400">{{ summary.queued }}</p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Sent</p>
                    <p class="mt-2 text-3xl font-extrabold text-emerald-400">{{ summary.sent }}</p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Failed</p>
                    <p class="mt-2 text-3xl font-extrabold text-red-400">{{ summary.failed }}</p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Skipped</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-400">{{ summary.skipped }}</p>
                </div>
            </div>

            <!-- Filters -->
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Notification History</h3>
                    <p class="text-sm" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">
                        Emergency fall SMS records for authorized clinical review.
                    </p>
                </div>

                <div class="w-full lg:w-auto">
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">
                        Search
                    </label>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Customer name, code, or phone..."
                        :class="[
                            'w-full sm:w-80 rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                            isDark
                                ? 'bg-[#0A2540] border-[#1B4F8A] text-white placeholder-sky-300/40 focus:border-sky-400'
                                : 'bg-sky-50 border-sky-300 text-slate-900 placeholder-slate-400 focus:border-[#1B9AF7]'
                        ]"
                    />
                </div>
            </div>

            <!-- Status Filter Buttons -->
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
                    class="rounded-xl px-4 py-2 text-xs font-bold uppercase tracking-wider transition border"
                    :class="selectedStatus === s.value
                        ? 'bg-gradient-to-r from-[#0D47A1] to-[#1B9AF7] text-white border-transparent shadow-lg'
                        : isDark
                            ? 'bg-[#0D3B66] border-[#1B4F8A] text-sky-200 hover:border-sky-400'
                            : 'bg-white border-sky-300 text-[#0D47A1] hover:bg-sky-50'"
                >
                    {{ s.label }}
                </button>
            </div>

            <!-- ===== NOTIFICATION CARDS ===== -->
            <div v-if="notifications.data.length === 0" :class="['rounded-2xl border shadow-xl p-12 text-center', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-sky-500/15 border border-sky-400/30">
                    <svg class="w-8 h-8 text-sky-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </div>
                <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-slate-800']">No notifications found</h3>
                <p class="mt-1 text-sm" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                    No SMS notification records match the current filters.
                </p>
            </div>

            <div v-else class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="n in notifications.data"
                    :key="n.id"
                    :class="[
                        'rounded-2xl border p-5 shadow-lg flex flex-col justify-between transition hover:-translate-y-0.5',
                        isDark ? 'bg-[#0D3B66] border-[#1B4F8A] hover:border-sky-400' : 'bg-white border-sky-300 hover:border-[#1B9AF7]'
                    ]"
                >
                    <!-- Card Header -->
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold uppercase tracking-wider text-sky-400">#{{ n.id }}</p>
                                <p class="mt-1 font-bold text-base truncate" :class="isDark ? 'text-white' : 'text-[#0D47A1]'">
                                    {{ n.event?.gait_session?.patient?.name ?? 'Unknown customer' }}
                                </p>
                                <p class="text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                                    {{ n.event?.gait_session?.patient?.code ?? 'N/A' }}
                                </p>
                            </div>

                            <div class="flex flex-col items-end gap-1 shrink-0">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold" :class="statusClass(n.status)">
                                    {{ statusLabel(n.status) }}
                                </span>
                                <span
                                    v-if="n.provider_message_id === 'SMARTSTEP-LOCAL-TEST'"
                                    class="rounded-full border border-amber-400/40 bg-amber-500/15 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-300"
                                    title="Local development test record. No SMS was sent."
                                >
                                    LOCAL TEST
                                </span>
                            </div>
                        </div>

                        <!-- Phone + Event time -->
                        <div class="mt-4 space-y-2 text-sm">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-sky-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                </svg>
                                <span class="font-mono text-xs" :class="isDark ? 'text-sky-100' : 'text-slate-800'">{{ n.recipient_phone }}</span>
                            </div>

                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-sky-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <span class="text-xs" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">
                                    Fall event: {{ formatDate(n.event?.started_at) }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-sky-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="text-xs font-mono break-all" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">
                                    {{ n.provider_message_id || '—' }}
                                </span>
                            </div>
                        </div>

                        <!-- Error -->
                        <div v-if="n.error_message" class="mt-3 rounded-xl border border-red-400/40 bg-red-500/15 px-3 py-2">
                            <p class="text-xs text-red-300 break-words">{{ n.error_message }}</p>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <div :class="['mt-4 pt-3 border-t flex items-center justify-between text-[11px]', isDark ? 'border-[#1B4F8A] text-sky-200/60' : 'border-sky-200 text-slate-500']">
                        <span>Created: {{ formatDate(n.created_at) }}</span>
                        <span v-if="n.sent_at">Sent: {{ formatDate(n.sent_at) }}</span>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="notifications.links && notifications.links.length > 3" class="flex flex-wrap justify-center gap-2">
                <template v-for="(link, index) in notifications.links" :key="index">
                    <button
                        v-if="link.url"
                        @click="router.visit(link.url, { preserveScroll: true, preserveState: true })"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                        :class="link.active
                            ? 'bg-gradient-to-r from-[#0D47A1] to-[#1B9AF7] text-white shadow'
                            : isDark
                                ? 'bg-[#0D3B66] border border-[#1B4F8A] text-sky-200 hover:bg-[#0D47A1]'
                                : 'bg-white border border-sky-300 text-[#0D47A1] hover:bg-sky-50'"
                    >
                        {{ pageLabel(link.label) }}
                    </button>
                </template>
            </div>

            <p class="text-xs" :class="isDark ? 'text-sky-300/60' : 'text-slate-500'">
                Showing page results only (paginated). "Queued" means the provider accepted the message; it is not confirmation of delivery.
            </p>
        </div>
    </AuthenticatedLayout>
</template>