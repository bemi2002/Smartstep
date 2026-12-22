<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    sessions: { type: Array, default: () => [] },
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

const totalJourneys = computed(() => props.sessions.length);
const completedJourneys = computed(() => props.sessions.filter(s => s.ended_at).length);
const activeJourneys = computed(() => props.sessions.filter(s => !s.ended_at).length);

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

    const totalSeconds = Math.max(0, Math.floor((endTime - startTime) / 1000));
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;

    if (hours > 0) return `${hours} hr ${minutes} min ${seconds} sec`;
    if (minutes > 0) return `${minutes} min ${seconds} sec`;
    return `${seconds} sec`;
}

function refreshHistory() {
    router.reload({ only: ['sessions'] });
}
</script>

<template>
    <Head title="GPS Location History" />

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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Route Logs</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">GPS Location History</h2>
                    <p class="mt-1 text-sm text-sky-100/90">View all recorded customer GPS journeys.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <button
                        @click="refreshHistory"
                        class="inline-flex items-center justify-center rounded-xl bg-white/15 border border-white/30 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white hover:bg-white/25 transition"
                    >
                        Refresh History
                    </button>
                    <Link
                        :href="route('gps-tracker.index')"
                        class="inline-flex items-center justify-center rounded-xl bg-white text-[#0D47A1] px-4 py-2 text-xs font-bold uppercase tracking-wider hover:bg-sky-50 transition shadow"
                    >
                        Back to GPS Tracker
                    </Link>
                </div>
            </div>

            <!-- Statistics -->
            <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Total Journeys</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ totalJourneys }}</p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Completed Journeys</p>
                    <p class="mt-2 text-3xl font-extrabold text-emerald-400">{{ completedJourneys }}</p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Active Journeys</p>
                    <p class="mt-2 text-3xl font-extrabold text-sky-400">{{ activeJourneys }}</p>
                </div>
            </div>

            <!-- Journey Table -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['flex flex-wrap items-center justify-between gap-3 border-b px-6 py-5', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <div>
                        <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Recorded Journeys</h3>
                        <p class="mt-0.5 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                            {{ totalJourneys }} journey(s) recorded
                        </p>
                    </div>
                </div>

                <div v-if="sessions.length" class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead :class="isDark ? 'bg-[#0A2540] text-sky-300' : 'bg-sky-50 text-[#0D47A1]'">
                            <tr>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Journey ID</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Start Time</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Duration</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">GPS Points</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                            <tr v-for="session in sessions" :key="session.id" :class="isDark ? 'hover:bg-[#0D47A1]/40' : 'hover:bg-sky-50/70'">
                                <td class="px-6 py-4 font-bold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">#{{ session.id }}</td>
                                <td class="px-6 py-4">
                                    <p class="font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">
                                        {{ session.patient?.name || 'Unknown customer' }}
                                    </p>
                                    <p class="text-xs" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">
                                        {{ session.patient?.code || 'No customer code' }}
                                    </p>
                                </td>
                                <td class="px-6 py-4" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">
                                    {{ formatDate(session.started_at) }}
                                </td>
                                <td class="px-6 py-4 font-semibold" :class="isDark ? 'text-sky-100' : 'text-slate-800'">
                                    {{ duration(session.started_at, session.ended_at) }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-bold" :class="isDark ? 'text-white' : 'text-slate-800'">
                                        {{ session.gps_points_count ?? 0 }}
                                    </span>
                                    <span class="text-xs" :class="isDark ? 'text-sky-300/60' : 'text-slate-500'"> points</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-xs font-bold border"
                                        :class="session.ended_at
                                            ? (isDark ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-green-100 text-green-700 border-green-200')
                                            : (isDark ? 'bg-sky-500/20 text-sky-300 border-sky-400/40' : 'bg-blue-100 text-blue-700 border-blue-200')"
                                    >
                                        {{ session.ended_at ? 'Completed' : 'Active' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <Link
                                        :href="route('gps-history.show', session.id)"
                                        title="View Journey"
                                        :class="[
                                            'inline-flex h-8 w-8 items-center justify-center rounded-lg border transition',
                                            isDark
                                                ? 'border-[#1B4F8A] bg-[#0A2540] text-sky-300 hover:border-sky-400 hover:bg-[#0D47A1]'
                                                : 'border-sky-300 bg-sky-50 text-[#0D47A1] hover:bg-sky-100'
                                        ]"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <div v-else class="px-6 py-16 text-center">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-sky-500/15 border border-sky-400/30">
                        <svg class="w-8 h-8 text-sky-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-slate-800']">No GPS journeys yet</h3>
                    <p class="mt-2 text-sm" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        Start recording a GPS journey and it will appear here.
                    </p>
                    <Link
                        :href="route('gps-tracker.index')"
                        class="mt-5 inline-block rounded-xl bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8] px-5 py-3 text-xs font-bold uppercase tracking-wider text-white shadow hover:brightness-110 transition"
                    >
                        Start GPS Tracking
                    </Link>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>