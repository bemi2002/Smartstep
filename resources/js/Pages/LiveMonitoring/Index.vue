<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';

defineProps({
    activeSessions: { type: Array, default: () => [] },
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
</script>

<template>
    <Head title="Live Gait Monitoring" />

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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Real-Time Telemetry</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">Live Gait Monitoring</h2>
                    <p class="mt-1 text-sm text-sky-100/90">
                        Monitor active Smart Step rehabilitation sessions and smart shoe devices.
                    </p>
                </div>

                <Link
                    :href="route('gait-sessions.index')"
                    class="inline-flex items-center justify-center rounded-xl bg-white/15 border border-white/30 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white hover:bg-white/25 transition"
                >
                    View All Sessions
                </Link>
            </div>

            <!-- Summary -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Active Sessions</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">
                        {{ activeSessions.length }}
                    </p>
                </div>

                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Connected Customers</p>
                    <p class="mt-2 text-3xl font-extrabold text-cyan-400">
                        {{ activeSessions.filter(s => s.patient).length }}
                    </p>
                </div>

                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Monitoring Status</p>
                    <p class="mt-2 text-lg font-extrabold" :class="activeSessions.length ? 'text-emerald-400' : 'text-slate-400'">
                        {{ activeSessions.length ? 'Sessions Available' : 'Waiting for Sessions' }}
                    </p>
                </div>
            </div>

            <!-- Active Sessions Table -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['flex flex-col justify-between gap-3 border-b px-6 py-5 sm:flex-row sm:items-center', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <div>
                        <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Active Gait Sessions</h3>
                        <p class="mt-0.5 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                            Select a session to open its monitoring dashboard.
                        </p>
                    </div>
                </div>

                <div v-if="activeSessions.length" class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead :class="isDark ? 'bg-[#0A2540] text-sky-300' : 'bg-sky-50 text-[#0D47A1]'">
                            <tr>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Session Type</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Left Device</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Right Device</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Started At</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                            <tr v-for="session in activeSessions" :key="session.id" :class="isDark ? 'hover:bg-[#0D47A1]/40' : 'hover:bg-sky-50/70'">
                                <td class="px-6 py-4 font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">
                                    {{ session.patient?.name ?? 'Unknown' }}
                                </td>
                                <td class="px-6 py-4" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">
                                    {{ session.type ?? 'General' }}
                                </td>
                                <td class="px-6 py-4" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">
                                    {{ session.left_device?.serial ?? 'Not assigned' }}
                                </td>
                                <td class="px-6 py-4" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">
                                    {{ session.right_device?.serial ?? 'Not assigned' }}
                                </td>
                                <td class="px-6 py-4" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">
                                    {{ new Date(session.started_at).toLocaleString() }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="rounded-full bg-emerald-500/20 border border-emerald-500/40 px-2.5 py-1 text-xs font-bold text-emerald-300">
                                        Active
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <Link
                                        :href="route('live-monitoring.show', session.id)"
                                        title="Monitor Session"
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
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </div>
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-slate-800']">No Active Sessions</h3>
                    <p class="mt-2 text-sm" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        Start a gait session before opening live monitoring.
                    </p>
                    <Link
                        :href="route('gait-sessions.create')"
                        class="mt-5 inline-block rounded-xl bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8] px-5 py-3 text-xs font-bold uppercase tracking-wider text-white shadow hover:brightness-110 transition"
                    >
                        Start New Session
                    </Link>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>