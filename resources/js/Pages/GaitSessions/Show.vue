<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';

defineProps({
    session: { type: Object, required: true },
});

const page = usePage();
const permissions = computed(() => page.props.auth.user?.permissions ?? []);
const can = (permission) => permissions.value.includes(permission);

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

const formatDate = (date) => {
    if (!date) return 'Not available';
    return new Date(date).toLocaleString();
};

const endSession = (sessionId) => {
    if (confirm('Are you sure you want to end this gait session?')) {
        router.post(route('gait-sessions.end', sessionId));
    }
};

const restartSession = (sessionId) => {
    if (confirm('Restart this gait session? This will clear the ended state and resume active monitoring.')) {
        router.post(route('gait-sessions.restart', sessionId), {}, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Gait Session Details" />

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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Session Overview</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">Gait Session #{{ session.id }}</h2>
                    <p class="mt-1 text-sm text-sky-100/90">
                        Customer gait monitoring and rehabilitation session details.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <!-- Back (Arrow Symbol) -->
                    <Link
                        :href="route('gait-sessions.index')"
                        title="Back to Sessions"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 border border-white/30 text-white hover:bg-white/25 transition"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>

                    <!-- Edit (Pencil Symbol) -->
                    <Link
                        :href="route('gait-sessions.edit', session.id)"
                        title="Edit Session"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white text-[#0D47A1] hover:bg-sky-50 transition shadow"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                    </Link>

                    <!-- End Session (Stop/Power Symbol) -->
                    <button
                        v-if="!session.ended_at"
                        type="button"
                        @click="endSession(session.id)"
                        title="End Session"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-red-400/50 bg-red-500/25 text-white hover:bg-red-500/40 transition"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 9h6v6H9V9z" />
                        </svg>
                    </button>

                    <!-- Restart Session (Refresh/Restart Symbol) -->
                    <button
                        v-if="session.ended_at"
                        type="button"
                        @click="restartSession(session.id)"
                        title="Restart Session"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-sky-400/50 bg-sky-500/25 text-white hover:bg-sky-500/40 transition"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </button>

                    <!-- Status Pill -->
                    <span
                        class="rounded-full px-4 py-2 text-xs font-bold border"
                        :class="session.ended_at
                            ? 'bg-slate-500/20 text-slate-300 border-slate-500/30'
                            : 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40'"
                    >
                        {{ session.ended_at ? 'Completed' : 'Active' }}
                    </span>
                </div>
            </div>

            <!-- Customer + Session Info -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <h3 :class="['text-lg font-bold mb-5', isDark ? 'text-white' : 'text-[#0D47A1]']">Customer Information</h3>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Customer Name</p>
                            <p class="mt-1 text-sm font-bold" :class="isDark ? 'text-white' : 'text-slate-900'">{{ session.patient?.name ?? 'Unknown' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Customer Code</p>
                            <p class="mt-1 text-sm font-bold text-sky-400">{{ session.patient?.code ?? 'Not available' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Session Type</p>
                            <p class="mt-1 text-sm font-semibold" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ session.type ?? 'General' }}</p>
                        </div>
                    </div>
                </div>

                <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <h3 :class="['text-lg font-bold mb-5', isDark ? 'text-white' : 'text-[#0D47A1]']">Session Information</h3>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Started At</p>
                            <p class="mt-1 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ formatDate(session.started_at) }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Ended At</p>
                            <p class="mt-1 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ formatDate(session.ended_at) }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Duration</p>
                            <p class="mt-1 text-sm font-semibold" :class="isDark ? 'text-sky-200' : 'text-slate-900'">
                                {{ session.ended_at ? 'Completed' : 'In progress' }}
                            </p>
                        </div>
                    </div>
                    <div v-if="session.notes" :class="['mt-5 border-t pt-5', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Session Notes</p>
                        <p class="mt-2 text-sm whitespace-pre-line" :class="isDark ? 'text-sky-100' : 'text-slate-800'">{{ session.notes }}</p>
                    </div>
                </div>
            </div>

            <!-- Smart Shoe Devices -->
            <div :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <h3 :class="['text-lg font-bold mb-5', isDark ? 'text-white' : 'text-[#0D47A1]']">Smart Shoe Devices</h3>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div :class="['rounded-xl border p-5', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Left Shoe</p>
                        <p class="mt-2 text-lg font-bold text-sky-400">{{ session.left_device?.serial ?? 'Not assigned' }}</p>
                    </div>
                    <div :class="['rounded-xl border p-5', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Right Shoe</p>
                        <p class="mt-2 text-lg font-bold text-sky-400">{{ session.right_device?.serial ?? 'Not assigned' }}</p>
                    </div>
                </div>
            </div>

            <!-- Activity Summary Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Telemetry Records</p>
                    <p class="mt-2 text-3xl font-extrabold text-sky-400">{{ session.telemetry?.length ?? 0 }}</p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Gait Events</p>
                    <p class="mt-2 text-3xl font-extrabold text-cyan-400">{{ session.events?.length ?? 0 }}</p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">GPS Points</p>
                    <p class="mt-2 text-3xl font-extrabold text-indigo-400">{{ session.gps_points?.length ?? 0 }}</p>
                </div>
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Alerts</p>
                    <p class="mt-2 text-3xl font-extrabold text-red-400">{{ session.alerts?.length ?? 0 }}</p>
                </div>
            </div>

            <!-- Gait Events -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['px-6 py-4 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Gait Events</h3>
                </div>
                <div v-if="session.events?.length" class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead :class="isDark ? 'bg-[#0A2540] text-sky-300' : 'bg-sky-50 text-[#0D47A1]'">
                            <tr>
                                <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-wider">Event Type</th>
                                <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-wider">Started At</th>
                                <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-wider">Duration (ms)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                            <tr v-for="event in session.events" :key="event.id">
                                <td class="px-6 py-3.5 font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">{{ event.type }}</td>
                                <td class="px-6 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ formatDate(event.started_at) }}</td>
                                <td class="px-6 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ event.duration_ms ?? '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="px-6 py-10 text-center text-sm" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">
                    No gait events recorded yet.
                </p>
            </div>

            <!-- Alerts -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['px-6 py-4 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Session Alerts</h3>
                </div>
                <div v-if="session.alerts?.length" class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                    <div v-for="alert in session.alerts" :key="alert.id" class="flex flex-col justify-between gap-2 px-6 py-4 sm:flex-row">
                        <div>
                            <p class="font-bold" :class="isDark ? 'text-white' : 'text-slate-900'">{{ alert.type }}</p>
                            <p class="mt-1 text-sm" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ alert.message }}</p>
                        </div>
                        <span class="h-fit rounded-full bg-red-500/20 border border-red-400/40 px-3 py-1 text-xs font-bold text-red-300">
                            {{ alert.severity }}
                        </span>
                    </div>
                </div>
                <p v-else class="px-6 py-10 text-center text-sm" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">
                    No alerts recorded for this session.
                </p>
            </div>

            <!-- Telemetry Preview -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['px-6 py-4 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Recent Telemetry</h3>
                </div>
                <div v-if="session.telemetry?.length" class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead :class="isDark ? 'bg-[#0A2540] text-sky-300' : 'bg-sky-50 text-[#0D47A1]'">
                            <tr>
                                <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-wider">Recorded At</th>
                                <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-wider">Heel Pressure</th>
                                <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-wider">Toe Pressure</th>
                                <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-wider">Heart Rate</th>
                                <th class="px-6 py-3 text-[11px] font-bold uppercase tracking-wider">Temperature</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                            <tr v-for="record in session.telemetry.slice(0, 10)" :key="record.id">
                                <td class="px-6 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ formatDate(record.recorded_at) }}</td>
                                <td class="px-6 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ record.fsr_heel ?? '-' }}</td>
                                <td class="px-6 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ record.fsr_toe ?? '-' }}</td>
                                <td class="px-6 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ record.hr ?? '-' }}</td>
                                <td class="px-6 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ record.skin_temp_c ?? '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="px-6 py-10 text-center text-sm" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">
                    No telemetry data recorded yet.
                </p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>