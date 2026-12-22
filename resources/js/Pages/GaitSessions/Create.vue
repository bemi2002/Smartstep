<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';

defineProps({
    patients: { type: Array, default: () => [] },
    devices: { type: Array, default: () => [] },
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

const form = useForm({
    patient_id: '',
    left_device_id: '',
    right_device_id: '',
    type: 'Walking Assessment',
    notes: '',
});

const submit = () => {
    form.post(route('gait-sessions.store'));
};
</script>

<template>
    <Head title="Start Gait Session" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-4xl space-y-6 pb-10">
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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Gait Monitoring</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">Start New Gait Session</h2>
                    <p class="mt-1 text-sm text-sky-100/90">
                        Select a customer and assign the smart shoe devices for monitoring.
                    </p>
                </div>
                <Link
                    :href="route('gait-sessions.index')"
                    class="inline-flex items-center justify-center rounded-xl bg-white/15 border border-white/30 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white hover:bg-white/25 transition"
                >
                    ← Back to Sessions
                </Link>
            </div>

            <!-- Form -->
            <form
                @submit.prevent="submit"
                :class="[
                    'space-y-6 rounded-2xl border p-6 shadow-xl sm:p-8',
                    isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300'
                ]"
            >
                <!-- Customer Info -->
                <div>
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">
                        Customer Information
                    </h3>
                    <p :class="['mt-1 text-sm', isDark ? 'text-sky-200/75' : 'text-slate-600']">
                        Choose the customer participating in this session.
                    </p>
                </div>

                <div>
                    <label :class="['mb-2 block text-xs font-bold uppercase tracking-wider', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                        Select Customer <span class="text-red-400">*</span>
                    </label>
                    <select
                        v-model="form.patient_id"
                        required
                        :class="[
                            'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                            isDark
                                ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                                : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                        ]"
                    >
                        <option value="" disabled>Select a customer</option>
                        <option v-for="patient in patients" :key="patient.id" :value="patient.id">
                            {{ patient.name }} ({{ patient.code }})
                        </option>
                    </select>
                    <p v-if="form.errors.patient_id" class="mt-1.5 text-xs text-red-400">{{ form.errors.patient_id }}</p>
                    <p v-if="!patients.length" class="mt-2 text-xs text-amber-400">
                        No customers available. Add a customer before starting a session.
                    </p>
                </div>

                <!-- Device Assignment -->
                <div :class="['border-t pt-6', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">
                        Smart Shoe Device Assignment
                    </h3>
                    <p :class="['mt-1 text-sm', isDark ? 'text-sky-200/75' : 'text-slate-600']">
                        Assign the left and right shoe devices. Device assignment is optional for now.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label :class="['mb-2 block text-xs font-bold uppercase tracking-wider', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                            Left Shoe Device
                        </label>
                        <select
                            v-model="form.left_device_id"
                            :class="[
                                'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                isDark
                                    ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                                    : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                            ]"
                        >
                            <option value="">No device assigned</option>
                            <option v-for="device in devices.filter(d => d.side === 'L')" :key="device.id" :value="device.id">
                                {{ device.serial }}
                            </option>
                        </select>
                        <p v-if="form.errors.left_device_id" class="mt-1.5 text-xs text-red-400">{{ form.errors.left_device_id }}</p>
                    </div>

                    <div>
                        <label :class="['mb-2 block text-xs font-bold uppercase tracking-wider', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                            Right Shoe Device
                        </label>
                        <select
                            v-model="form.right_device_id"
                            :class="[
                                'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                isDark
                                    ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                                    : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                            ]"
                        >
                            <option value="">No device assigned</option>
                            <option v-for="device in devices.filter(d => d.side === 'R')" :key="device.id" :value="device.id">
                                {{ device.serial }}
                            </option>
                        </select>
                        <p v-if="form.errors.right_device_id" class="mt-1.5 text-xs text-red-400">{{ form.errors.right_device_id }}</p>
                    </div>
                </div>

                <!-- Session Details -->
                <div :class="['border-t pt-6', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">
                        Session Details
                    </h3>
                </div>

                <div>
                    <label :class="['mb-2 block text-xs font-bold uppercase tracking-wider', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                        Session Type
                    </label>
                    <select
                        v-model="form.type"
                        :class="[
                            'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                            isDark
                                ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                                : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                        ]"
                    >
                        <option value="Walking Assessment">Walking Assessment</option>
                        <option value="Balance Assessment">Balance Assessment</option>
                        <option value="Rehabilitation">Rehabilitation</option>
                        <option value="Free Walking">Free Walking</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div>
                    <label :class="['mb-2 block text-xs font-bold uppercase tracking-wider', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                        Notes
                    </label>
                    <textarea
                        v-model="form.notes"
                        rows="4"
                        placeholder="Enter observations or session notes..."
                        :class="[
                            'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                            isDark
                                ? 'bg-[#0A2540] border-[#1B4F8A] text-white placeholder-sky-300/40 focus:border-sky-400'
                                : 'bg-sky-50 border-sky-300 text-slate-900 placeholder-slate-400 focus:border-[#1B9AF7]'
                        ]"
                    ></textarea>
                    <p v-if="form.errors.notes" class="mt-1.5 text-xs text-red-400">{{ form.errors.notes }}</p>
                </div>

                <!-- Actions -->
                <div :class="['flex flex-col-reverse justify-end gap-3 border-t pt-6 sm:flex-row', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <Link
                        :href="route('gait-sessions.index')"
                        :class="[
                            'px-5 py-2.5 rounded-xl text-center text-xs font-semibold uppercase tracking-wider border transition',
                            isDark
                                ? 'bg-[#0D3B66] text-sky-200 border-[#1B4F8A] hover:border-sky-400'
                                : 'bg-slate-100 text-slate-700 border-slate-300 hover:bg-slate-200'
                        ]"
                    >
                        Cancel
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing || !patients.length"
                        :class="[
                            'px-6 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider text-white shadow-lg transition hover:brightness-110',
                            form.processing || !patients.length ? 'opacity-50 cursor-not-allowed' : '',
                            'bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8]'
                        ]"
                    >
                        {{ form.processing ? 'Starting Session...' : 'Start Gait Session' }}
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>