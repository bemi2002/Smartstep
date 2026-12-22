<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
    recentSessions: { type: Array, default: () => [] },
    recentAlerts: { type: Array, default: () => [] },
    activity: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? {});
const roles = computed(() => user.value?.roles ?? []);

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

const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return 'Good morning';
    if (hour < 18) return 'Good afternoon';
    return 'Good evening';
});

const statCards = computed(() => [
    { label: 'Total Customers', value: props.stats.patients ?? 0, description: 'Registered customers', icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z', accent: isDark.value ? '#1B9AF7' : '#1B9AF7', badgeBg: isDark.value ? 'bg-[#1B9AF7]/20 text-sky-300 border-[#1B9AF7]/40' : 'bg-sky-100 text-[#0D47A1] border-sky-300' },
    { label: 'Total Devices', value: props.stats.devices ?? 0, description: 'Registered smart shoes', icon: 'M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z', accent: '#38BDF8', badgeBg: isDark.value ? 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30' : 'bg-cyan-100 text-cyan-800 border-cyan-300' },
    { label: 'Connected Devices', value: props.stats.connectedDevices ?? 0, description: 'Seen in the last 5 minutes', icon: 'M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0', accent: '#10B981', badgeBg: isDark.value ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : 'bg-emerald-100 text-emerald-800 border-emerald-300' },
    { label: 'Active Sessions', value: props.stats.activeSessions ?? 0, description: 'Currently ongoing', icon: 'M13 10V3L4 14h7v7l9-11h-7z', accent: '#F59E0B', badgeBg: isDark.value ? 'bg-amber-500/15 text-amber-300 border-amber-500/30' : 'bg-amber-100 text-amber-800 border-amber-300' },
    { label: "Today's Telemetry", value: props.stats.todayTelemetry ?? 0, description: 'Sensor readings recorded today', icon: 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', accent: '#06B6D4', badgeBg: isDark.value ? 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30' : 'bg-sky-100 text-sky-800 border-sky-300' },
    { label: 'Unacknowledged Alerts', value: props.stats.unacknowledgedAlerts ?? 0, description: 'Alerts requiring attention', icon: 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', accent: '#EF4444', badgeBg: isDark.value ? 'bg-red-500/15 text-red-300 border-red-500/30' : 'bg-red-100 text-red-800 border-red-300' },
]);

const activityMax = computed(() => Math.max(1, ...props.activity.map(i => Number(i.total) || 0)));
function barHeight(total) { return `${Math.max((Number(total) / activityMax.value) * 100, 4)}%`; }
function formatDateTime(value) {
    if (!value) return 'Not available';
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return 'Not available';
    return d.toLocaleString(undefined, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
}
function formatActivityDate(value) {
    if (!value) return '';
    const d = new Date(`${value}T00:00:00`);
    if (Number.isNaN(d.getTime())) return value;
    return d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric' });
}
function severityClass(severity) {
    switch ((severity ?? '').toLowerCase()) {
        case 'critical': return 'bg-red-500/20 text-red-300 border border-red-500/40';
        case 'high': return 'bg-orange-500/20 text-orange-300 border border-orange-500/40';
        case 'medium':
        case 'warning': return 'bg-amber-500/20 text-amber-300 border border-amber-500/40';
        default: return 'bg-blue-500/20 text-blue-300 border border-blue-500/40';
    }
}
</script>

<template>
    <Head title="BioStep Dashboard" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-7xl space-y-8 pb-10">
            <!-- Greeting Banner -->
            <section
                :class="[
                    'relative overflow-hidden rounded-2xl border p-6 sm:p-8 shadow-xl transition-colors duration-300',
                    isDark
                        ? 'bg-gradient-to-r from-[#0A2540] via-[#0D47A1] to-[#1B9AF7] border-[#38BDF8]/40'
                        : 'bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8] border-white/50 text-white'
                ]"
            >
                <div class="absolute inset-0 pointer-events-none opacity-10" style="background-image: linear-gradient(to right, #fff 1px, transparent 1px), linear-gradient(to bottom, #fff 1px, transparent 1px); background-size: 32px 32px;"></div>
                <div class="relative z-10">
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">
                        {{ greeting }}, {{ user.name || 'BioStep User' }}
                    </h1>
                    <p class="mt-2 text-sm sm:text-base text-sky-100/90 max-w-3xl">
                        Monitor gait sessions, foot pressure, heart rate, GPS alerts, and foot humidity in real time.
                    </p>
                </div>
            </section>

            <!-- Stat Cards -->
            <section>
                <div class="mb-5">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">System Overview</h3>
                    <p :class="['text-sm', isDark ? 'text-sky-200/80' : 'text-sky-900/80']">Real-time statistics from your Smart Step ecosystem</p>
                </div>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="card in statCards"
                        :key="card.label"
                        :class="[
                            'group relative overflow-hidden rounded-2xl border p-5 shadow-lg transition-all duration-200 hover:-translate-y-1',
                            isDark
                                ? 'bg-[#0D3B66] border-[#1B4F8A] hover:border-sky-400'
                                : 'bg-white border-sky-300 hover:border-[#1B9AF7]'
                        ]"
                    >
                        <div class="absolute bottom-0 left-0 right-0 h-1" :style="{ backgroundColor: card.accent }"></div>
                        <div class="flex items-start justify-between">
                            <div>
                                <p :class="['text-xs font-semibold uppercase tracking-wider', isDark ? 'text-sky-200/75' : 'text-sky-800']">{{ card.label }}</p>
                                <p :class="['mt-2 text-3xl font-extrabold', isDark ? 'text-white' : 'text-[#0D47A1]']">{{ Number(card.value).toLocaleString() }}</p>
                            </div>
                            <div :class="['flex h-11 w-11 items-center justify-center rounded-xl border', card.badgeBg]">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" :d="card.icon" />
                                </svg>
                            </div>
                        </div>
                        <p :class="['mt-3 text-xs', isDark ? 'text-sky-200/70' : 'text-slate-600']">{{ card.description }}</p>
                    </div>
                </div>
            </section>

            <!-- Device Health -->
            <section :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Device Health</h3>
                        <p :class="['text-sm', isDark ? 'text-sky-200/80' : 'text-slate-600']">Smart-shoe connection and battery overview</p>
                    </div>
                    <span class="rounded-full bg-emerald-500/20 border border-emerald-400/40 px-3 py-1 text-xs font-semibold text-emerald-300">Live status</span>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div :class="['rounded-xl p-4 border', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs text-sky-300">Connected devices</p>
                        <p class="mt-2 text-2xl font-bold text-emerald-400">{{ stats.connectedDevices ?? 0 }}</p>
                    </div>
                    <div :class="['rounded-xl p-4 border', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs text-sky-300">Total registered devices</p>
                        <p :class="['mt-2 text-2xl font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">{{ stats.devices ?? 0 }}</p>
                    </div>
                    <div :class="['rounded-xl p-4 border', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                        <p class="text-xs text-sky-300">Low battery devices</p>
                        <p class="mt-2 text-2xl font-bold text-orange-400">{{ stats.lowBatteryDevices ?? 0 }}</p>
                        <p class="mt-1 text-[11px] opacity-75">Battery at or below 20%</p>
                    </div>
                </div>
            </section>

            <!-- Activity Chart -->
            <section :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div class="mb-6">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Seven-Day Sensor Activity</h3>
                    <p :class="['text-sm', isDark ? 'text-sky-200/80' : 'text-slate-600']">Telemetry readings recorded each day</p>
                </div>
                <div v-if="activity.length" :class="['flex h-60 items-end justify-around gap-3 border-b px-2 pt-4', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <div v-for="item in activity" :key="item.date" class="flex h-full flex-1 flex-col items-center justify-end">
                        <span :class="['mb-2 text-xs font-bold', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">{{ Number(item.total).toLocaleString() }}</span>
                        <div class="flex h-40 w-full items-end justify-center">
                            <div
                                class="w-full max-w-12 rounded-t-lg transition-all duration-300 shadow-lg"
                                :class="isDark ? 'bg-gradient-to-t from-[#0D3B66] via-[#0D47A1] to-[#38BDF8]' : 'bg-gradient-to-t from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8]'"
                                :style="{ height: barHeight(item.total) }"
                            ></div>
                        </div>
                        <span :class="['mt-3 text-xs', isDark ? 'text-sky-200/80' : 'text-slate-600']">{{ formatActivityDate(item.date) }}</span>
                    </div>
                </div>
                <div v-else class="rounded-xl bg-sky-500/10 p-8 text-center text-sm">No sensor activity recorded yet.</div>
            </section>

            <!-- Sessions + Alerts -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Recent Gait Sessions</h3>
                            <p :class="['text-sm', isDark ? 'text-sky-200/80' : 'text-slate-600']">Latest customer monitoring sessions</p>
                        </div>
                        <span class="rounded-full bg-sky-500/20 px-3 py-1 text-xs font-semibold text-sky-300">{{ recentSessions.length }} recent</span>
                    </div>
                    <div v-if="recentSessions.length" class="space-y-3">
                        <div v-for="session in recentSessions" :key="session.id" :class="['rounded-xl border p-4', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                <div>
                                    <p :class="['font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">{{ session.patient?.name || 'Unknown customer' }}</p>
                                    <p class="text-xs opacity-80">Customer code: {{ session.patient?.code || 'N/A' }}</p>
                                    <p class="mt-1 text-xs">Type: <span class="font-semibold text-sky-400">{{ session.type || 'General monitoring' }}</span></p>
                                </div>
                                <div class="text-xs sm:text-right">
                                    <p class="font-medium">{{ formatDateTime(session.started_at) }}</p>
                                    <p class="opacity-75">{{ session.telemetry_count ?? 0 }} readings</p>
                                    <span class="mt-2 inline-block rounded-full px-2.5 py-0.5 text-[11px] font-bold border" :class="session.ended_at ? 'bg-slate-500/20 text-slate-300 border-slate-500/30' : 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40'">
                                        {{ session.ended_at ? 'Completed' : 'Active' }}
                                    </span>
                                </div>
                            </div>
                            <div class="mt-3 border-t border-sky-400/20 pt-3 text-[11px] flex gap-4">
                                <span>Left: <strong>{{ session.left_device?.serial || 'Not assigned' }}</strong></span>
                                <span>Right: <strong>{{ session.right_device?.serial || 'Not assigned' }}</strong></span>
                            </div>
                        </div>
                    </div>
                    <div v-else class="rounded-xl bg-sky-500/10 p-8 text-center text-sm">No gait sessions recorded yet.</div>
                </section>

                <section :class="['rounded-2xl border p-6 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <div class="mb-5">
                        <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Recent Alerts</h3>
                        <p :class="['text-sm', isDark ? 'text-sky-200/80' : 'text-slate-600']">Latest system notifications and warnings</p>
                    </div>
                    <div v-if="recentAlerts.length" class="space-y-3">
                        <div v-for="alert in recentAlerts" :key="alert.id" :class="['flex flex-col justify-between gap-3 rounded-xl border p-4 sm:flex-row sm:items-center', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                            <div>
                                <p :class="['font-bold text-sm', isDark ? 'text-white' : 'text-[#0D47A1]']">{{ alert.message || 'System alert' }}</p>
                                <p class="text-xs opacity-80">Customer: {{ alert.gait_session?.patient?.name || 'Not specified' }}</p>
                                <p class="text-[11px] opacity-70">{{ formatDateTime(alert.created_at) }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold capitalize" :class="severityClass(alert.severity)">{{ alert.severity || 'Info' }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold border" :class="alert.acknowledged_at ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-orange-500/20 text-orange-300 border-orange-500/40'">
                                    {{ alert.acknowledged_at ? 'Acknowledged' : 'Pending' }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div v-else class="rounded-xl bg-sky-500/10 p-8 text-center text-sm">No alerts have been recorded.</div>
                </section>
            </div>

            <!-- Quick Access -->
            <section :class="['rounded-2xl border p-6 shadow-lg flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div>
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Quick Access</h3>
                    <p :class="['text-sm', isDark ? 'text-sky-200/80' : 'text-slate-600']">Jump straight into customer management and device controls</p>
                </div>
                <Link
                    href="/patients"
                    class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8] px-5 py-3 text-sm font-semibold text-white shadow-lg transition hover:brightness-110"
                >
                    <span>View Customers</span>
                    <span>→</span>
                </Link>
            </section>

            <footer class="text-center text-xs opacity-60">BioStep Smart Shoe Monitoring System</footer>
        </div>
    </AuthenticatedLayout>
</template>