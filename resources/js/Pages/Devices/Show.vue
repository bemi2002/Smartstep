<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    device: { type: Object, required: true },
    deviceToken: { type: String, default: null },
    recentTelemetry: { type: Array, default: () => [] },
    recentEvents: { type: Array, default: () => [] },
});

const page = usePage();
const permissions = computed(() => page.props.auth.user?.permissions ?? []);
const can = (permission) => permissions.value.includes(permission);
const copied = ref(false);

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

const formatDateTime = (value) => {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';
    return date.toLocaleString();
};

const sideLabel = (side) => ({ L: 'Left (L)', R: 'Right (R)' }[side] ?? side ?? '-');

const connectionStatus = (lastSeenAt) => {
    if (!lastSeenAt) return { label: 'Never connected', className: isDark.value ? 'bg-slate-500/20 text-slate-300 border border-slate-500/30' : 'bg-gray-100 text-gray-700' };
    const last = new Date(lastSeenAt).getTime();
    if (Number.isNaN(last)) return { label: 'Unknown', className: isDark.value ? 'bg-slate-500/20 text-slate-300 border border-slate-500/30' : 'bg-gray-100 text-gray-700' };
    const minutes = (Date.now() - last) / 60000;
    if (minutes <= 10) return { label: 'Online', className: isDark.value ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-green-100 text-green-800' };
    if (minutes <= 60 * 24) return { label: 'Recently seen', className: isDark.value ? 'bg-amber-500/20 text-amber-300 border border-amber-500/40' : 'bg-amber-100 text-amber-800' };
    return { label: 'Offline', className: isDark.value ? 'bg-slate-500/20 text-slate-300 border border-slate-500/30' : 'bg-gray-100 text-gray-700' };
};

const copyToken = async () => {
    if (!props.deviceToken) return;
    try {
        await navigator.clipboard.writeText(props.deviceToken);
        copied.value = true;
        setTimeout(() => { copied.value = false; }, 2000);
    } catch {
        copied.value = false;
    }
};

const regenerateToken = () => {
    if (!window.confirm(`Regenerate the authentication token for "${props.device.serial}"? The current token will stop working immediately.`)) return;
    router.post(route('devices.regenerate-token', props.device.id), {}, { preserveScroll: true });
};

const deleteDevice = () => {
    if (!window.confirm(`Delete device "${props.device.serial}"? This action cannot be undone.`)) return;
    router.delete(route('devices.destroy', props.device.id));
};

const hasActivity = computed(() =>
    (props.recentTelemetry?.length ?? 0) > 0 || (props.recentEvents?.length ?? 0) > 0
);
</script>

<template>
    <Head :title="`Device: ${device.serial}`" />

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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Device Details</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">{{ device.serial }}</h2>
                    <p class="mt-1 text-sm text-sky-100/90">Smart Step smart shoe device information.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <Link
                        :href="route('devices.index')"
                        title="Back to Devices"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 border border-white/30 text-white hover:bg-white/25 transition"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>

                    <button
                        v-if="can('delete devices')"
                        type="button"
                        title="Delete Device"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-red-400/50 bg-red-500/25 text-white hover:bg-red-500/40 transition"
                        @click="deleteDevice"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Flash -->
            <div v-if="$page.props.flash?.success" class="rounded-xl border border-emerald-400/40 bg-emerald-500/15 px-4 py-3 text-sm text-emerald-300">
                {{ $page.props.flash.success }}
            </div>
            <div v-if="$page.props.flash?.error" class="rounded-xl border border-red-400/40 bg-red-500/15 px-4 py-3 text-sm text-red-300">
                {{ $page.props.flash.error }}
            </div>

            <!-- Device Token Banner (High-contrast / readable) -->
            <div v-if="deviceToken" class="rounded-2xl border-2 border-sky-400/60 bg-[#0A2540] p-6 shadow-2xl">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-sky-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                            Device Authentication Token (shown once)
                        </h3>
                        <p class="mt-1 text-sm text-sky-200">
                            Copy and securely save this token now. For security, it will
                            <span class="font-bold text-white">not be shown again</span>
                            and the server only stores a hash.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#0D47A1] to-[#1B9AF7] px-4 py-2 text-xs font-bold uppercase tracking-wider text-white shadow-lg hover:brightness-110 transition shrink-0"
                        @click="copyToken"
                    >
                        <svg v-if="!copied" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                        </svg>
                        <svg v-else class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        {{ copied ? 'Copied!' : 'Copy Token' }}
                    </button>
                </div>
                <div class="mt-4 overflow-x-auto rounded-xl border border-sky-400/40 bg-[#132347] px-4 py-3.5 font-mono text-sm font-semibold text-white tracking-wide break-all">
                    {{ deviceToken }}
                </div>
            </div>

            <!-- Main Grid -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Device Info -->
                <div :class="['rounded-2xl border shadow-xl overflow-hidden lg:col-span-2', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <div :class="['px-6 py-4 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                        <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Device Information</h3>
                        <p :class="['mt-0.5 text-sm', isDark ? 'text-sky-200/75' : 'text-slate-600']">Registered smart shoe device details and status.</p>
                    </div>

                    <dl class="grid grid-cols-1 gap-x-6 gap-y-5 p-6 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Serial Number</dt>
                            <dd class="mt-1 text-sm font-bold text-sky-400">{{ device.serial }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Shoe Side</dt>
                            <dd class="mt-1 text-sm font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">{{ sideLabel(device.side) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Customer</dt>
                            <dd class="mt-1 text-sm font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">
                                {{ device.patient?.name || 'Unassigned' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Firmware Version</dt>
                            <dd class="mt-1 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ device.firmware_version || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Battery Percentage</dt>
                            <dd class="mt-1 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-900'">
                                <span v-if="device.battery_pct !== null && device.battery_pct !== undefined">{{ device.battery_pct }}%</span>
                                <span v-else>-</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Last Seen</dt>
                            <dd class="mt-1 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ formatDateTime(device.last_seen_at) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Connection Status</dt>
                            <dd class="mt-1">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold" :class="connectionStatus(device.last_seen_at).className">
                                    {{ connectionStatus(device.last_seen_at).label }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Registered At</dt>
                            <dd class="mt-1 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ formatDateTime(device.created_at) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Last Updated</dt>
                            <dd class="mt-1 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ formatDateTime(device.updated_at) }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Right Column -->
                <div class="space-y-6">
                    <!-- Device Security -->
                    <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                        <div :class="['px-6 py-4 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                            <h3 :class="['text-base font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Device Security</h3>
                            <p class="mt-0.5 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">Authentication token management.</p>
                        </div>
                        <div class="p-6 space-y-3">
                            <p class="text-sm" :class="isDark ? 'text-sky-100/90' : 'text-slate-600'">
                                The device token is stored securely as a hash and cannot be viewed later.
                            </p>
                            <p class="text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                                If the token is lost or compromised, regenerate it. The old token stops working immediately and the new one is shown once above.
                            </p>
                            <div class="pt-2">
                                <button
                                    v-if="can('edit devices')"
                                    type="button"
                                    @click="regenerateToken"
                                    :class="[
                                        'inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider border transition',
                                        isDark
                                            ? 'bg-[#0A2540] text-sky-200 border-[#1B4F8A] hover:border-sky-400'
                                            : 'bg-slate-100 text-slate-700 border-slate-300 hover:bg-slate-200'
                                    ]"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    Regenerate Token
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Device Activity (real telemetry + events) -->
                    <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                        <div :class="['px-6 py-4 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                            <h3 :class="['text-base font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Device Activity</h3>
                            <p class="mt-0.5 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">Latest readings and gait events received from this shoe.</p>
                        </div>
                        <div class="p-6">
                            <div v-if="!hasActivity" :class="['rounded-xl border border-dashed px-4 py-8 text-center', isDark ? 'border-[#1B4F8A] bg-[#0A2540]/60' : 'border-sky-300 bg-sky-50']">
                                <p class="text-sm font-bold" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">No telemetry data yet</p>
                                <p class="mt-1 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                                    When the shoe sends a heartbeat, telemetry, or events, the latest entries will appear here.
                                </p>
                            </div>

                            <div v-else class="space-y-4">
                                <!-- Recent Telemetry -->
                                <div v-if="(recentTelemetry?.length ?? 0) > 0">
                                    <p class="text-[11px] font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">Recent Telemetry</p>
                                    <div class="space-y-2">
                                        <div v-for="t in recentTelemetry" :key="t.id" :class="['rounded-xl border p-3 text-xs', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                                            <p class="font-semibold" :class="isDark ? 'text-white' : 'text-slate-800'">{{ formatDateTime(t.recorded_at) }}</p>
                                            <p :class="isDark ? 'text-sky-200/80' : 'text-slate-600'" class="mt-1">
                                                HR {{ t.hr ?? '-' }} BPM · Heel {{ t.fsr_heel ?? '-' }} · Toe {{ t.fsr_toe ?? '-' }} ·
                                                L {{ t.skin_temp_left_c ?? '-' }}°C / R {{ t.skin_temp_right_c ?? '-' }}°C · Batt {{ t.battery_pct ?? '-' }}%
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Recent Events -->
                                <div v-if="(recentEvents?.length ?? 0) > 0">
                                    <p class="text-[11px] font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">Recent Gait Events</p>
                                    <div class="space-y-2">
                                        <div v-for="e in recentEvents" :key="e.id" :class="['rounded-xl border p-3 text-xs flex justify-between items-center', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A]' : 'bg-sky-50 border-sky-200']">
                                            <div>
                                                <p class="font-bold uppercase" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">{{ (e.type || '').replaceAll('_', ' ') }}</p>
                                                <p :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">{{ formatDateTime(e.started_at) }}</p>
                                            </div>
                                            <span class="font-semibold text-sky-400">
                                                {{ e.duration_ms ? `${e.duration_ms} ms` : '' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>