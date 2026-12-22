<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';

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

const form = useForm({
    serial: '',
    side: '',
    firmware_version: '',
    battery_pct: '',
    last_seen_at: '',
});

const submit = () => {
    form.post(route('devices.store'));
};
</script>

<template>
    <Head title="Register Device" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-3xl space-y-6 pb-10">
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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Hardware Registration</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">Register New Device</h2>
                    <p class="mt-1 text-sm text-sky-100/90">Add a Smart Step smart shoe device to the system.</p>
                </div>
                <Link
                    :href="route('devices.index')"
                    class="inline-flex items-center justify-center rounded-xl bg-white/15 border border-white/30 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white hover:bg-white/25 transition"
                >
                    ← Back to Devices
                </Link>
            </div>

            <!-- Form Card -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['px-6 py-5 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Device Information</h3>
                    <p :class="['mt-1 text-sm', isDark ? 'text-sky-200/75' : 'text-slate-600']">
                        Enter the device details. A secure authentication token will be generated after registration.
                    </p>
                </div>

                <form class="space-y-6 p-6" @submit.prevent="submit">
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="serial" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Serial Number *
                            </label>
                            <input
                                id="serial"
                                v-model="form.serial"
                                type="text"
                                required
                                autofocus
                                placeholder="e.g. SS-LEFT-0001"
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white placeholder-sky-300/40 focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 placeholder-slate-400 focus:border-[#1B9AF7]'
                                ]"
                            />
                            <p v-if="form.errors.serial" class="mt-1.5 text-xs text-red-400">{{ form.errors.serial }}</p>
                        </div>

                        <div>
                            <label for="side" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Shoe Side *
                            </label>
                            <select
                                id="side"
                                v-model="form.side"
                                required
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                                ]"
                            >
                                <option value="">Select side</option>
                                <option value="L">Left (L)</option>
                                <option value="R">Right (R)</option>
                            </select>
                            <p v-if="form.errors.side" class="mt-1.5 text-xs text-red-400">{{ form.errors.side }}</p>
                        </div>

                        <div>
                            <label for="firmware_version" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Firmware Version
                            </label>
                            <input
                                id="firmware_version"
                                v-model="form.firmware_version"
                                type="text"
                                placeholder="e.g. 1.0.0"
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white placeholder-sky-300/40 focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 placeholder-slate-400 focus:border-[#1B9AF7]'
                                ]"
                            />
                            <p v-if="form.errors.firmware_version" class="mt-1.5 text-xs text-red-400">{{ form.errors.firmware_version }}</p>
                        </div>

                        <div>
                            <label for="battery_pct" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Battery Percentage (Optional)
                            </label>
                            <input
                                id="battery_pct"
                                v-model="form.battery_pct"
                                type="number"
                                min="0"
                                max="100"
                                placeholder="0 - 100"
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white placeholder-sky-300/40 focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 placeholder-slate-400 focus:border-[#1B9AF7]'
                                ]"
                            />
                            <p v-if="form.errors.battery_pct" class="mt-1.5 text-xs text-red-400">{{ form.errors.battery_pct }}</p>
                        </div>

                        <div>
                            <label for="last_seen_at" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Last Communication (Optional)
                            </label>
                            <input
                                id="last_seen_at"
                                v-model="form.last_seen_at"
                                type="datetime-local"
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                                ]"
                            />
                            <p v-if="form.errors.last_seen_at" class="mt-1.5 text-xs text-red-400">{{ form.errors.last_seen_at }}</p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-amber-400/40 bg-amber-500/15 px-4 py-3 text-sm text-amber-300">
                        A device authentication token will be generated on save. It will be shown <span class="font-bold">only once</span> — copy and store it securely.
                    </div>

                    <div :class="['flex items-center justify-end gap-3 border-t pt-5', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                        <Link
                            :href="route('devices.index')"
                            :class="[
                                'px-4 py-2.5 rounded-xl text-xs font-semibold uppercase tracking-wider border transition',
                                isDark
                                    ? 'bg-[#0D3B66] text-sky-200 border-[#1B4F8A] hover:border-sky-400'
                                    : 'bg-slate-100 text-slate-700 border-slate-300 hover:bg-slate-200'
                            ]"
                        >
                            Cancel
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            :class="[
                                'px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider text-white shadow-lg transition hover:brightness-110',
                                form.processing ? 'opacity-50 cursor-not-allowed' : '',
                                'bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8]'
                            ]"
                        >
                            {{ form.processing ? 'Registering...' : 'Register Device' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>