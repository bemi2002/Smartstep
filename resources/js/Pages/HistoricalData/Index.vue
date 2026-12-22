<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    sessions: { type: Object, required: true },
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

const formatDate = (date) => {
    if (!date) return 'Not available';
    return new Date(date).toLocaleString();
};

const pageLabel = (label) =>
    label.replace('&laquo;', '<<').replace('&raquo;', '>>').replace(/<[^>]*>/g, '').trim();

// Pagination info
const totalSessions = computed(() => props.sessions.total ?? props.sessions.data?.length ?? 0);
const fromItem = computed(() => props.sessions.from ?? 1);
const toItem = computed(() => props.sessions.to ?? props.sessions.data?.length ?? 0);

// Prev / Next links from Laravel paginator
const prevLink = computed(() => {
    const links = props.sessions.links ?? [];
    const idx = links.findIndex(l => l.label?.includes('Previous') || l.label?.includes('&laquo;'));
    return idx >= 0 ? links[idx] : null;
});
const nextLink = computed(() => {
    const links = props.sessions.links ?? [];
    const idx = links.findIndex(l => l.label?.includes('Next') || l.label?.includes('&raquo;'));
    return idx >= 0 ? links[idx] : null;
});
const numberedLinks = computed(() =>
    (props.sessions.links ?? []).filter(
        l => !l.label?.includes('Previous') &&
             !l.label?.includes('Next') &&
             !l.label?.includes('&laquo;') &&
             !l.label?.includes('&raquo;')
    )
);
</script>

<template>
    <Head title="Historical Gait Data" />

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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Archive</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">Historical Gait Data</h2>
                    <p class="mt-1 text-sm text-sky-100/90">
                        Review previously recorded Smart Step gait sessions.
                    </p>
                </div>

                <div :class="['rounded-xl border px-4 py-2 backdrop-blur-md', isDark ? 'bg-black/30 border-white/20' : 'bg-black/20 border-white/30']">
                    <p class="text-[10px] uppercase tracking-widest text-sky-200 font-semibold">Per Page</p>
                    <p class="text-sm font-bold text-white">20 sessions</p>
                </div>
            </div>

            <!-- Summary -->
            <div :class="['rounded-2xl border p-6 shadow-lg flex flex-wrap items-center justify-between gap-4', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div>
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Session History</h3>
                    <p class="mt-0.5 text-sm" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">
                        Browse saved sensor readings and gait activity.
                    </p>
                </div>
                <div :class="['text-sm font-semibold', isDark ? 'text-sky-300' : 'text-[#0D47A1]']">
                    Showing
                    <span class="font-extrabold">{{ fromItem }}</span>–<span class="font-extrabold">{{ toItem }}</span>
                    of <span class="font-extrabold">{{ totalSessions }}</span>
                </div>
            </div>

            <!-- Sessions Table -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead :class="isDark ? 'bg-[#0A2540] text-sky-300' : 'bg-sky-50 text-[#0D47A1]'">
                            <tr>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Session</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Started At</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Readings</th>
                                <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                            <tr
                                v-for="session in sessions.data"
                                :key="session.id"
                                :class="isDark ? 'hover:bg-[#0D47A1]/40' : 'hover:bg-sky-50/70'"
                            >
                                <td class="px-6 py-4 font-bold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">
                                    #{{ session.id }}
                                </td>
                                <td class="px-6 py-4 font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">
                                    {{ session.patient?.name || 'Unknown customer' }}
                                </td>
                                <td class="px-6 py-4" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">
                                    {{ formatDate(session.started_at) }}
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="px-2.5 py-1 rounded-full text-xs font-bold border"
                                        :class="session.ended_at
                                            ? (isDark ? 'bg-slate-500/20 text-slate-300 border-slate-500/30' : 'bg-gray-100 text-gray-700 border-gray-200')
                                            : (isDark ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-green-100 text-green-700 border-green-200')"
                                    >
                                        {{ session.ended_at ? 'Completed' : 'Active' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-bold" :class="isDark ? 'text-white' : 'text-slate-800'">
                                    {{ session.telemetry_count ?? 0 }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <Link
                                        :href="route('historical-data.show', session.id)"
                                        title="View Details"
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

                            <tr v-if="sessions.data.length === 0">
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <p class="font-semibold" :class="isDark ? 'text-white' : 'text-slate-800'">
                                        No historical sessions found.
                                    </p>
                                    <p class="mt-1 text-sm" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                                        Start a gait session to begin collecting data.
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination (20 per page) -->
                <div
                    v-if="sessions.links && sessions.links.length > 3"
                    :class="['flex flex-col items-center justify-between gap-3 border-t px-4 py-4 sm:flex-row sm:px-6', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']"
                >
                    <p class="text-sm" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        Showing <span class="font-bold">{{ fromItem }}</span> to
                        <span class="font-bold">{{ toItem }}</span> of
                        <span class="font-bold">{{ totalSessions }}</span> sessions
                    </p>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <!-- Prev -->
                        <Link
                            v-if="prevLink && prevLink.url"
                            :href="prevLink.url"
                            preserve-scroll
                            :class="[
                                'rounded-lg px-3 py-1.5 text-xs font-semibold transition border',
                                isDark
                                    ? 'border-[#1B4F8A] bg-[#0A2540] text-sky-200 hover:bg-[#0D47A1]'
                                    : 'border-sky-300 bg-sky-50 text-[#0D47A1] hover:bg-sky-100'
                            ]"
                        >
                            ← Prev
                        </Link>
                        <span
                            v-else
                            :class="[
                                'rounded-lg px-3 py-1.5 text-xs font-semibold border opacity-40',
                                isDark ? 'border-[#1B4F8A] text-sky-300' : 'border-sky-200 text-slate-500'
                            ]"
                        >
                            ← Prev
                        </span>

                        <!-- Numbered pages -->
                        <template v-for="(link, index) in numberedLinks" :key="index">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                                :class="link.active
                                    ? 'bg-gradient-to-r from-[#0D47A1] to-[#1B9AF7] text-white shadow'
                                    : isDark
                                        ? 'bg-[#0A2540] text-sky-200 hover:bg-[#0D47A1]'
                                        : 'bg-sky-50 text-[#0D47A1] hover:bg-sky-100'"
                            >
                                {{ pageLabel(link.label) }}
                            </Link>
                            <span
                                v-else
                                class="rounded-lg px-3 py-1.5 text-xs opacity-40"
                            >
                                {{ pageLabel(link.label) }}
                            </span>
                        </template>

                        <!-- Next -->
                        <Link
                            v-if="nextLink && nextLink.url"
                            :href="nextLink.url"
                            preserve-scroll
                            :class="[
                                'rounded-lg px-3 py-1.5 text-xs font-semibold transition border',
                                isDark
                                    ? 'border-[#1B4F8A] bg-[#0A2540] text-sky-200 hover:bg-[#0D47A1]'
                                    : 'border-sky-300 bg-sky-50 text-[#0D47A1] hover:bg-sky-100'
                            ]"
                        >
                            Next →
                        </Link>
                        <span
                            v-else
                            :class="[
                                'rounded-lg px-3 py-1.5 text-xs font-semibold border opacity-40',
                                isDark ? 'border-[#1B4F8A] text-sky-300' : 'border-sky-200 text-slate-500'
                            ]"
                        >
                            Next →
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>