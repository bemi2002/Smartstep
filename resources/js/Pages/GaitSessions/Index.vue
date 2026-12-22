<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';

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

const deleteSession = (id) => {
    if (confirm('Are you sure you want to delete this gait session?')) {
        router.delete(route('gait-sessions.destroy', id));
    }
};
</script>

<template>
    <Head title="Gait Sessions" />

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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Monitoring</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">Gait Sessions</h2>
                    <p class="mt-1 text-sm text-sky-100/90">
                        Manage customer gait monitoring and rehabilitation sessions.
                    </p>
                </div>

                <Link
                    :href="route('gait-sessions.create')"
                    class="inline-flex items-center justify-center rounded-xl bg-white/20 border border-white/40 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-white/30 transition"
                >
                    + Start New Session
                </Link>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Total Sessions</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ sessions.length }}</p>
                </div>

                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Active Sessions</p>
                    <p class="mt-2 text-3xl font-extrabold text-emerald-400">{{ sessions.filter(s => !s.ended_at).length }}</p>
                </div>

                <div :class="['rounded-2xl border p-5 shadow-lg', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Completed Sessions</p>
                    <p class="mt-2 text-3xl font-extrabold" :class="isDark ? 'text-slate-300' : 'text-slate-700'">{{ sessions.filter(s => s.ended_at).length }}</p>
                </div>
            </div>

            <!-- Sessions Table -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['px-6 py-5 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">All Gait Sessions</h3>
                </div>

                <div v-if="sessions.length" class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead :class="isDark ? 'bg-[#0A2540] text-sky-300' : 'bg-sky-50 text-[#0D47A1]'">
                            <tr>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Session Type</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Left Device</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Right Device</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Started At</th>
                                <th class="px-6 py-3.5 text-[11px] font-bold uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                            <tr v-for="session in sessions" :key="session.id" :class="isDark ? 'hover:bg-[#0D47A1]/40' : 'hover:bg-sky-50/70'">
                                <td class="px-6 py-4 font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">
                                    {{ session.patient?.name ?? 'Unknown Customer' }}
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
                                    <span
                                        class="rounded-full px-2.5 py-1 text-xs font-bold border"
                                        :class="session.ended_at
                                            ? (isDark ? 'bg-slate-500/20 text-slate-300 border-slate-500/30' : 'bg-gray-100 text-gray-700 border-gray-200')
                                            : (isDark ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-green-100 text-green-800 border-green-200')"
                                    >
                                        {{ session.ended_at ? 'Completed' : 'Active' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end items-center gap-2">
                                        <!-- View (Eye Symbol) -->
                                        <Link
                                            :href="route('gait-sessions.show', session.id)"
                                            title="View Session"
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

                                        <!-- Edit (Pencil Symbol) -->
                                        <Link
                                            :href="route('gait-sessions.edit', session.id)"
                                            title="Edit Session"
                                            :class="[
                                                'inline-flex h-8 w-8 items-center justify-center rounded-lg border transition',
                                                isDark
                                                    ? 'border-sky-400/40 bg-sky-500/20 text-sky-300 hover:bg-sky-500/30'
                                                    : 'border-[#1B9AF7]/40 bg-sky-100 text-[#0D47A1] hover:bg-sky-200'
                                            ]"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </Link>

                                        <!-- Delete (Trash Symbol) -->
                                        <button
                                            type="button"
                                            title="Delete Session"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-400/40 bg-red-500/15 text-red-300 hover:bg-red-500/25 transition"
                                            @click="deleteSession(session.id)"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <div v-else class="px-6 py-16 text-center">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-sky-500/15 border border-sky-400/30">
                        <svg class="w-8 h-8 text-sky-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-slate-800']">No gait sessions yet</h3>
                    <p class="mt-2 text-sm" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        Start a new session to begin monitoring customer gait activity.
                    </p>
                    <Link
                        :href="route('gait-sessions.create')"
                        class="mt-5 inline-block rounded-xl bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8] px-5 py-3 text-xs font-bold uppercase tracking-wider text-white shadow hover:brightness-110 transition"
                    >
                        Start First Session
                    </Link>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>