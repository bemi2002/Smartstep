<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    alerts: { type: Object, required: true },
    filters: { type: Object, default: () => ({ status: 'all' }) },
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

const selectedFilter = ref(props.filters.status || 'all');

const changeFilter = (filter) => {
    selectedFilter.value = filter;
    router.get(
        route('alerts.index'),
        { status: filter },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

const acknowledge = (alert) => {
    if (alert.acknowledged_at) return;
    if (confirm('Are you sure you want to acknowledge this alert?')) {
        router.patch(route('alerts.acknowledge', alert.id), {}, { preserveScroll: true });
    }
};

const formatDate = (date) => {
    if (!date) return 'N/A';
    return new Date(date).toLocaleString();
};

const severityClass = (severity) => {
    const classes = {
        critical: isDark.value
            ? 'bg-red-500/20 text-red-300 border border-red-400/40'
            : 'bg-red-100 text-red-800 border border-red-200',
        high: isDark.value
            ? 'bg-orange-500/20 text-orange-300 border border-orange-400/40'
            : 'bg-orange-100 text-orange-800 border border-orange-200',
        warning: isDark.value
            ? 'bg-amber-500/20 text-amber-300 border border-amber-400/40'
            : 'bg-yellow-100 text-yellow-800 border border-yellow-200',
        medium: isDark.value
            ? 'bg-amber-500/20 text-amber-300 border border-amber-400/40'
            : 'bg-yellow-100 text-yellow-800 border border-yellow-200',
        info: isDark.value
            ? 'bg-sky-500/20 text-sky-300 border border-sky-400/40'
            : 'bg-blue-100 text-blue-800 border border-blue-200',
        low: isDark.value
            ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/40'
            : 'bg-green-100 text-green-800 border border-green-200',
    };
    return classes[severity] || (isDark.value
        ? 'bg-slate-500/20 text-slate-300 border border-slate-500/30'
        : 'bg-gray-100 text-gray-700 border border-gray-200');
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

const pageLabel = (label) =>
    label.replace('&laquo;', '<<').replace('&raquo;', '>>').replace(/<[^>]*>/g, '').trim();
</script>

<template>
    <Head title="Alerts" />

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
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">Smart Step Alerts</h2>
                    <p class="mt-1 text-sm text-sky-100/90">
                        Monitor and manage Smart Step notifications.
                    </p>
                </div>

                <span class="rounded-full bg-white/20 border border-white/40 px-4 py-2 text-xs font-bold uppercase tracking-wider text-white">
                    {{ totalAlerts }} total
                </span>
            </div>

            <!-- Summary -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Total Alerts</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ totalAlerts }}</p>
                </div>

                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Unacknowledged</p>
                    <p class="mt-2 text-3xl font-extrabold text-amber-400">
                        {{ alerts.data.filter(a => !a.acknowledged_at).length }}
                    </p>
                </div>

                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Acknowledged</p>
                    <p class="mt-2 text-3xl font-extrabold text-emerald-400">
                        {{ alerts.data.filter(a => a.acknowledged_at).length }}
                    </p>
                </div>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Alert History</h3>
                    <p class="text-sm" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">
                        Monitor and manage Smart Step notifications.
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
                        class="rounded-xl px-4 py-2 text-xs font-bold uppercase tracking-wider transition border"
                        :class="selectedFilter === filter.value
                            ? 'bg-gradient-to-r from-[#0D47A1] to-[#1B9AF7] text-white border-transparent shadow-lg'
                            : isDark
                                ? 'bg-[#0D3B66] border-[#1B4F8A] text-sky-200 hover:border-sky-400'
                                : 'bg-white border-sky-300 text-[#0D47A1] hover:bg-sky-50'"
                    >
                        {{ filter.label }}
                    </button>
                </div>
            </div>

            <!-- Alert List -->
            <div :class="['overflow-hidden rounded-2xl border shadow-xl', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div v-if="alerts.data.length === 0" class="p-12 text-center">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-sky-500/15 border border-sky-400/30">
                        <svg class="w-8 h-8 text-sky-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </div>
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-slate-800']">No alerts found</h3>
                    <p class="mt-1 text-sm" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        There are no alerts in this category yet.
                    </p>
                </div>

                <div v-else class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                    <div
                        v-for="alert in alerts.data"
                        :key="alert.id"
                        :class="['p-5 transition', isDark ? 'hover:bg-[#0D47A1]/30' : 'hover:bg-sky-50/70']"
                    >
                        <div class="flex flex-col justify-between gap-4 sm:flex-row">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="font-bold capitalize text-sm" :class="isDark ? 'text-white' : 'text-slate-900'">
                                        {{ alertType(alert.type) }}
                                    </h4>

                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase"
                                        :class="severityClass(alert.severity)"
                                    >
                                        {{ alert.severity }}
                                    </span>

                                    <span
                                        v-if="alert.acknowledged_at"
                                        class="rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 px-2.5 py-0.5 text-[11px] font-bold"
                                    >
                                        Acknowledged
                                    </span>

                                    <span
                                        v-else
                                        class="rounded-full bg-amber-500/20 text-amber-300 border border-amber-400/40 px-2.5 py-0.5 text-[11px] font-bold"
                                    >
                                        Pending
                                    </span>
                                </div>

                                <p class="mt-2 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-700'">
                                    {{ alert.message }}
                                </p>

                                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                                    <span>Session: <strong>{{ alert.gait_session?.id ?? 'N/A' }}</strong></span>
                                    <span>Customer: <strong>{{ alert.gait_session?.patient?.name ?? 'N/A' }}</strong></span>
                                    <span>Created: {{ formatDate(alert.created_at) }}</span>
                                    <span v-if="alert.acknowledged_by">
                                        Acknowledged by: <strong>{{ alert.acknowledged_by.name }}</strong>
                                    </span>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center">
                                <button
                                    v-if="!alert.acknowledged_at"
                                    @click="acknowledge(alert)"
                                    :class="[
                                        'inline-flex h-9 w-9 items-center justify-center rounded-xl border transition',
                                        isDark
                                            ? 'border-emerald-400/40 bg-emerald-500/20 text-emerald-300 hover:bg-emerald-500/30'
                                            : 'border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                                    ]"
                                    title="Acknowledge Alert"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </button>

                                <span
                                    v-else
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-emerald-400/40 bg-emerald-500/20 text-emerald-300"
                                    title="Acknowledged"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div
                v-if="alerts.links && alerts.links.length > 3"
                class="flex flex-wrap items-center justify-center gap-2"
            >
                <template v-for="(link, index) in alerts.links" :key="index">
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
        </div>
    </AuthenticatedLayout>
</template>