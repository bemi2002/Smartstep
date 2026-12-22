<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    clinicians: { type: Array, default: () => [] },
    users: { type: Array, default: () => [] },
    patient: { type: Object, default: null },
});

const page = usePage();
const currentUser = computed(() => page.props.auth.user);
const roles = computed(() => currentUser.value?.roles ?? []);
const isAdmin = computed(() => roles.value.includes('admin'));
const isEdit = computed(() => !!props.patient);

// Synchronous theme read so it never flips back to dark on navigation
const getInitialTheme = () => {
    if (typeof window === 'undefined') return 'dark';
    return localStorage.getItem('smartstep_theme') === 'light' ? 'light' : 'dark';
};
const theme = ref(getInitialTheme());
const syncTheme = () => {
    theme.value = getInitialTheme();
};

onMounted(() => {
    syncTheme();
    window.addEventListener('smartstep-theme-changed', syncTheme);
});
onUnmounted(() => {
    window.removeEventListener('smartstep-theme-changed', syncTheme);
});

const isDark = computed(() => theme.value === 'dark');

const toDateInput = (value) => {
    if (!value) return '';
    return String(value).slice(0, 10);
};

const form = useForm({
    name: props.patient?.name ?? '',
    birth_date: toDateInput(props.patient?.birth_date),
    sex: props.patient?.sex ?? '',
    height_cm: props.patient?.height_cm ?? '',
    weight_kg: props.patient?.weight_kg ?? '',
    notes: props.patient?.notes ?? '',
    emergency_contact_name: props.patient?.emergency_contact_name ?? '',
    emergency_contact_phone: props.patient?.emergency_contact_phone ?? '',
    consent_at: toDateInput(props.patient?.consent_at),
    clinician_id: props.patient?.clinician_id ? String(props.patient.clinician_id) : '',
    user_id: props.patient?.user_id ? String(props.patient.user_id) : '',
});

const submit = () => {
    if (isEdit.value) {
        form.patch(route('patients.update', props.patient.id));
        return;
    }
    form.post(route('patients.store'));
};
</script>

<template>
    <Head :title="isEdit ? 'Edit Customer' : 'Register Customer'" />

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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">
                        Customer Profile
                    </p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">
                        {{ isEdit ? 'Edit Customer' : 'Register Customer' }}
                    </h2>
                    <p class="mt-1 text-sm text-sky-100/90">
                        {{ isEdit ? 'Update customer record details.' : 'Create a new customer record for Smart Step.' }}
                    </p>
                </div>
                <Link
                    :href="route('patients.index')"
                    class="inline-flex items-center justify-center rounded-xl bg-white/15 border border-white/30 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white hover:bg-white/25 transition"
                >
                    ← Back to Customers
                </Link>
            </div>

            <!-- Form Card -->
            <div
                :class="[
                    'rounded-2xl border shadow-xl overflow-hidden',
                    isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300'
                ]"
            >
                <div :class="['px-6 py-5 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">
                        Customer Information
                    </h3>
                    <p :class="['mt-1 text-sm', isDark ? 'text-sky-200/75' : 'text-slate-600']">
                        Fields marked with * are required.{{ isEdit ? '' : ' The customer code is generated automatically.' }}
                    </p>
                </div>

                <form class="space-y-6 p-6" @submit.prevent="submit">
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <!-- Name -->
                        <div class="md:col-span-2">
                            <label for="name" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Customer Name *
                            </label>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                required
                                autofocus
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                                ]"
                            />
                            <p v-if="form.errors.name" class="mt-1.5 text-xs text-red-400">{{ form.errors.name }}</p>
                        </div>

                        <!-- Birth Date -->
                        <div>
                            <label for="birth_date" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Date of Birth
                            </label>
                            <input
                                id="birth_date"
                                v-model="form.birth_date"
                                type="date"
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                                ]"
                            />
                            <p v-if="form.errors.birth_date" class="mt-1.5 text-xs text-red-400">{{ form.errors.birth_date }}</p>
                        </div>

                        <!-- Sex -->
                        <div>
                            <label for="sex" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Sex
                            </label>
                            <select
                                id="sex"
                                v-model="form.sex"
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                                ]"
                            >
                                <option value="">Select sex</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                            <p v-if="form.errors.sex" class="mt-1.5 text-xs text-red-400">{{ form.errors.sex }}</p>
                        </div>

                        <!-- Height -->
                        <div>
                            <label for="height_cm" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Height (cm)
                            </label>
                            <input
                                id="height_cm"
                                v-model="form.height_cm"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="e.g. 170"
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white placeholder-sky-300/40 focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 placeholder-slate-400 focus:border-[#1B9AF7]'
                                ]"
                            />
                            <p v-if="form.errors.height_cm" class="mt-1.5 text-xs text-red-400">{{ form.errors.height_cm }}</p>
                        </div>

                        <!-- Weight -->
                        <div>
                            <label for="weight_kg" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Weight (kg)
                            </label>
                            <input
                                id="weight_kg"
                                v-model="form.weight_kg"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="e.g. 65"
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white placeholder-sky-300/40 focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 placeholder-slate-400 focus:border-[#1B9AF7]'
                                ]"
                            />
                            <p v-if="form.errors.weight_kg" class="mt-1.5 text-xs text-red-400">{{ form.errors.weight_kg }}</p>
                        </div>

                        <!-- Assigned Clinician -->
                        <div>
                            <label for="clinician_id" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Assigned Clinician
                            </label>
                            <template v-if="isAdmin">
                                <select
                                    id="clinician_id"
                                    v-model="form.clinician_id"
                                    :class="[
                                        'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                        isDark
                                            ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                                            : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                                    ]"
                                >
                                    <option value="">Unassigned</option>
                                    <option v-for="clinician in clinicians" :key="clinician.id" :value="String(clinician.id)">
                                        {{ clinician.name }} ({{ clinician.email }})
                                    </option>
                                </select>
                            </template>
                            <template v-else>
                                <div
                                    :class="[
                                        'w-full rounded-xl px-4 py-2.5 text-sm border',
                                        isDark
                                            ? 'bg-[#0A2540]/70 border-[#1B4F8A] text-sky-200'
                                            : 'bg-sky-100 border-sky-200 text-[#0D47A1]'
                                    ]"
                                >
                                    {{ currentUser?.name }} (you)
                                </div>
                                <p :class="['mt-1 text-xs', isDark ? 'text-sky-200/70' : 'text-slate-600']">
                                    Customers you register are assigned to you automatically.
                                </p>
                            </template>
                            <p v-if="form.errors.clinician_id" class="mt-1.5 text-xs text-red-400">{{ form.errors.clinician_id }}</p>
                        </div>

                        <!-- Linked User Account (Admin only) -->
                        <div v-if="isAdmin" class="md:col-span-2">
                            <label for="user_id" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Link Existing User Account (Optional)
                            </label>
                            <select
                                id="user_id"
                                v-model="form.user_id"
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                                ]"
                            >
                                <option value="">No linked account</option>
                                <option v-for="u in users" :key="u.id" :value="String(u.id)">
                                    {{ u.name }} ({{ u.email }})
                                </option>
                            </select>
                            <p :class="['mt-1 text-xs', isDark ? 'text-sky-200/70' : 'text-slate-600']">
                                Optional. Link this customer record to an existing login account.
                            </p>
                            <p v-if="form.errors.user_id" class="mt-1.5 text-xs text-red-400">{{ form.errors.user_id }}</p>
                        </div>

                        <!-- Emergency Contact Section Divider -->
                        <div :class="['md:col-span-2 border-t pt-5', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                            <h3 :class="['text-base font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">
                                Emergency Contact
                            </h3>
                            <p :class="['mt-1 text-sm', isDark ? 'text-sky-200/75' : 'text-slate-600']">
                                These details will be used for emergency SMS notifications if a suspected fall is detected.
                            </p>
                        </div>

                        <!-- Emergency Contact Name -->
                        <div>
                            <label for="emergency_contact_name" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Emergency Contact Name
                            </label>
                            <input
                                id="emergency_contact_name"
                                v-model="form.emergency_contact_name"
                                type="text"
                                placeholder="e.g. Family member's name"
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white placeholder-sky-300/40 focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 placeholder-slate-400 focus:border-[#1B9AF7]'
                                ]"
                            />
                            <p v-if="form.errors.emergency_contact_name" class="mt-1.5 text-xs text-red-400">{{ form.errors.emergency_contact_name }}</p>
                        </div>

                        <!-- Emergency Contact Phone -->
                        <div>
                            <label for="emergency_contact_phone" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Emergency Contact Phone
                            </label>
                            <input
                                id="emergency_contact_phone"
                                v-model="form.emergency_contact_phone"
                                type="tel"
                                placeholder="+251912345678"
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white placeholder-sky-300/40 focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 placeholder-slate-400 focus:border-[#1B9AF7]'
                                ]"
                            />
                            <p v-if="form.errors.emergency_contact_phone" class="mt-1.5 text-xs text-red-400">{{ form.errors.emergency_contact_phone }}</p>
                            <p :class="['mt-1 text-xs', isDark ? 'text-sky-200/60' : 'text-slate-500']">
                                Supported formats: 09XXXXXXXX, 07XXXXXXXX, +2519XXXXXXXX, +2517XXXXXXXX, 2519XXXXXXXX, 2517XXXXXXXX.
                            </p>
                        </div>

                        <!-- Notes -->
                        <div class="md:col-span-2">
                            <label for="notes" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Notes
                            </label>
                            <textarea
                                id="notes"
                                v-model="form.notes"
                                rows="4"
                                placeholder="Clinical notes, observations, or relevant history..."
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white placeholder-sky-300/40 focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 placeholder-slate-400 focus:border-[#1B9AF7]'
                                ]"
                            ></textarea>
                            <p v-if="form.errors.notes" class="mt-1.5 text-xs text-red-400">{{ form.errors.notes }}</p>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div :class="['flex items-center justify-end gap-3 border-t pt-5', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                        <Link
                            :href="route('patients.index')"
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
                                'px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider text-white shadow-lg transition',
                                form.processing ? 'opacity-50 cursor-not-allowed' : 'hover:brightness-110',
                                isDark
                                    ? 'bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8]'
                                    : 'bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8]'
                            ]"
                        >
                            {{ form.processing ? 'Saving...' : (isEdit ? 'Update Customer' : 'Save Customer') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>