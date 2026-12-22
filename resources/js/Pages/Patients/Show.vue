<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    patient: { type: Object, required: true },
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

const formatDate = (value) => {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return String(value).slice(0, 10);
    return date.toLocaleDateString();
};

const formatDateTime = (value) => {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return String(value);
    return date.toLocaleString();
};

const display = (value, suffix = '') => {
    if (value === null || value === undefined || value === '') return '-';
    return `${value}${suffix}`;
};

const consentStatus = computed(() => props.patient.consent_status || 'missing');
const consentLabel = computed(() => {
    if (consentStatus.value === 'granted') return 'Consent Granted';
    if (consentStatus.value === 'withdrawn') return 'Consent Withdrawn';
    return 'Consent Missing';
});
const consentBadgeClass = computed(() => {
    if (consentStatus.value === 'granted') return 'bg-emerald-500/20 text-emerald-300 ring-emerald-400/40';
    if (consentStatus.value === 'withdrawn') return 'bg-red-500/20 text-red-300 ring-red-400/40';
    return 'bg-amber-500/20 text-amber-300 ring-amber-400/40';
});

const smsEligible = computed(() => !!props.patient.sms_eligible);
const smsEnabled = computed(() => !!page.props.sms_alerts_enabled);
const emergencyPhone = computed(() => props.patient.emergency_contact_phone || '');
const emergencyName = computed(() => props.patient.emergency_contact_name || '');
const hasValidPhone = computed(() => !!props.patient.has_valid_emergency_phone);

const grantConsent = () => {
    if (!window.confirm(`Record consent for ${props.patient.name}? This will store the current date and time.`)) return;
    router.post(route('patients.consent.grant', props.patient.id), {}, { preserveScroll: true });
};

const withdrawConsent = () => {
    if (!window.confirm(`Withdraw consent for ${props.patient.name}? Future emergency SMS notifications will be disabled.`)) return;
    router.post(route('patients.consent.withdraw', props.patient.id), {}, { preserveScroll: true });
};

const deletePatient = () => {
    if (!window.confirm(`Delete customer "${props.patient.name}" (${props.patient.code})? This action cannot be undone.`)) {
        return;
    }
    router.delete(route('patients.destroy', props.patient.id));
};
</script>

<template>
    <Head :title="`Customer: ${patient.name}`" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-7xl space-y-6 pb-10">
            <!-- Header Banner (no Edit button — edit is via modal on Index) -->
            <div
                :class="[
                    'rounded-2xl border p-6 shadow-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4',
                    isDark
                        ? 'bg-gradient-to-r from-[#0A2540] via-[#0D47A1] to-[#1B9AF7] border-[#38BDF8]/40'
                        : 'bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8] border-white/50 text-white'
                ]"
            >
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Customer Profile</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">{{ patient.name }}</h2>
                    <p class="mt-1 text-sm text-sky-100/90">
                        Customer Code: <span class="font-bold text-white">{{ patient.code }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <Link
                        :href="route('patients.index')"
                        title="Back to Customers"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 border border-white/30 text-white hover:bg-white/25 transition"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>

                    <button
                        v-if="can('delete patients')"
                        type="button"
                        title="Delete Customer"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-red-400/50 bg-red-500/25 text-white hover:bg-red-500/40 transition"
                        @click="deletePatient"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Flash -->
            <div v-if="$page.props.flash?.success" class="rounded-xl border border-emerald-400/40 bg-emerald-500/15 px-4 py-3 text-sm text-emerald-300">{{ $page.props.flash.success }}</div>
            <div v-if="$page.props.flash?.error" class="rounded-xl border border-red-400/40 bg-red-500/15 px-4 py-3 text-sm text-red-300">{{ $page.props.flash.error }}</div>

            <!-- Grid -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Personal Info -->
                <div :class="['rounded-2xl border shadow-xl overflow-hidden lg:col-span-2', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <div :class="['px-6 py-4 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                        <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Personal Information</h3>
                        <p :class="['mt-0.5 text-sm', isDark ? 'text-sky-200/75' : 'text-slate-600']">Core customer demographics and clinical details.</p>
                    </div>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-5 p-6 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Customer Name</dt>
                            <dd class="mt-1 text-sm font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">{{ patient.name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Customer Code</dt>
                            <dd class="mt-1 text-sm font-bold text-sky-400">{{ patient.code }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Date of Birth</dt>
                            <dd class="mt-1 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ formatDate(patient.birth_date) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Sex</dt>
                            <dd class="mt-1 text-sm capitalize" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ patient.sex || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Height</dt>
                            <dd class="mt-1 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ display(patient.height_cm, ' cm') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Weight</dt>
                            <dd class="mt-1 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ display(patient.weight_kg, ' kg') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Registration Date</dt>
                            <dd class="mt-1 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ formatDate(patient.created_at) }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Notes</dt>
                            <dd :class="['mt-1.5 whitespace-pre-line rounded-xl border px-4 py-3 text-sm', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-sky-100' : 'bg-sky-50 border-sky-200 text-slate-800']">{{ patient.notes || 'No notes recorded.' }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Right Column -->
                <div class="space-y-6">
                    <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                        <div :class="['px-6 py-4 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                            <h3 :class="['text-base font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Care Assignment</h3>
                        </div>
                        <div class="space-y-4 p-6">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Assigned Clinician</p>
                                <p class="mt-1 text-sm font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">{{ patient.clinician?.name || 'Unassigned' }}</p>
                                <p v-if="patient.clinician?.email" class="text-xs text-sky-400">{{ patient.clinician.email }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Linked User Account</p>
                                <p class="mt-1 text-sm font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">{{ patient.user?.name || 'No linked account' }}</p>
                                <p v-if="patient.user?.email" class="text-xs text-sky-400">{{ patient.user.email }}</p>
                            </div>
                        </div>
                    </div>

                    <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                        <div :class="['px-6 py-4 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                            <h3 :class="['text-base font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Emergency Contact</h3>
                            <p class="mt-0.5 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">Contact for suspected fall notifications.</p>
                        </div>
                        <div class="space-y-4 p-6">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Contact Name</p>
                                <p class="mt-1 text-sm font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">{{ emergencyName || 'Not registered' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Phone Number</p>
                                <p class="mt-1 text-sm">
                                    <a v-if="emergencyPhone" :href="`tel:${emergencyPhone}`" class="font-bold text-sky-400 hover:underline">{{ emergencyPhone }}</a>
                                    <span v-else :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">Not registered</span>
                                </p>
                                <p v-if="emergencyPhone && !hasValidPhone" class="mt-1 text-xs text-red-400">This number is not a supported Ethiopian format.</p>
                            </div>
                            <div v-if="!emergencyName || !emergencyPhone" class="rounded-xl border border-amber-400/40 bg-amber-500/15 px-3.5 py-2.5">
                                <p class="text-xs text-amber-300">Emergency contact information is incomplete. A valid name and phone number are required before emergency SMS can be sent.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Consent & SMS -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['px-6 py-4 border-b flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <div>
                        <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Emergency SMS Consent</h3>
                        <p class="mt-0.5 text-sm" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">Explicit customer consent is required before any emergency SMS is sent. Entering a contact number does not grant consent.</p>
                    </div>
                    <span class="inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-bold ring-1" :class="consentBadgeClass">{{ consentLabel }}</span>
                </div>

                <div class="grid grid-cols-1 gap-6 p-6 lg:grid-cols-3">
                    <div class="space-y-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Consent Status</p>
                            <p class="mt-1 text-sm font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">{{ consentLabel }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Consent Granted At</p>
                            <p class="mt-1 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ formatDateTime(patient.consent_at) }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Consent Withdrawn At</p>
                            <p class="mt-1 text-sm" :class="isDark ? 'text-sky-100' : 'text-slate-900'">{{ formatDateTime(patient.consent_withdrawn_at) }}</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Emergency SMS Eligibility</p>
                        <div class="rounded-xl border p-4" :class="smsEligible ? 'border-emerald-400/40 bg-emerald-500/15' : 'border-amber-400/40 bg-amber-500/15'">
                            <p class="text-sm font-bold" :class="smsEligible ? 'text-emerald-300' : 'text-amber-300'">{{ smsEligible ? 'Eligible (when SMS alerts are enabled)' : 'Not eligible for emergency SMS' }}</p>
                            <ul class="mt-2 space-y-1 text-xs" :class="smsEligible ? 'text-emerald-200' : 'text-amber-200'">
                                <li>{{ patient.has_current_consent ? '✓' : '•' }} Current consent: {{ patient.has_current_consent ? 'granted' : 'missing/withdrawn' }}</li>
                                <li>{{ emergencyName ? '✓' : '•' }} Emergency contact name: {{ emergencyName ? 'present' : 'missing' }}</li>
                                <li>{{ hasValidPhone ? '✓' : '•' }} Valid emergency phone: {{ hasValidPhone ? 'present' : 'missing/invalid' }}</li>
                                <li>{{ smsEnabled ? '✓' : '•' }} SMS alerts system setting: {{ smsEnabled ? 'enabled' : 'disabled (safe default)' }}</li>
                            </ul>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <p class="text-xs font-semibold uppercase tracking-wider" :class="isDark ? 'text-sky-300/70' : 'text-slate-500'">Manage Consent</p>
                        <div v-if="can('edit patients')" class="flex flex-wrap gap-3">
                            <button type="button" class="inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-emerald-500 disabled:cursor-not-allowed disabled:opacity-40 transition" :disabled="!emergencyName || !hasValidPhone" @click="grantConsent">
                                {{ patient.has_current_consent ? 'Reconfirm Consent' : 'Record Consent Granted' }}
                            </button>
                            <button type="button" class="inline-flex items-center rounded-xl border border-red-400/40 bg-red-500/20 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-red-300 hover:bg-red-500/30 disabled:cursor-not-allowed disabled:opacity-40 transition" :disabled="consentStatus === 'missing'" @click="withdrawConsent">
                                Withdraw Consent
                            </button>
                        </div>
                        <p v-else class="text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">You do not have permission to change consent.</p>
                        <p v-if="(!emergencyName || !hasValidPhone) && can('edit patients')" class="text-xs text-amber-300">Add a valid emergency contact name and Ethiopian phone number before recording consent.</p>
                        <p class="text-xs" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">Recording consent saves the exact date and time. Withdrawing consent prevents any future emergency SMS for this customer.</p>
                    </div>
                </div>

                <div :class="['border-t px-6 py-5', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <h4 :class="['text-sm font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Consent History</h4>
                    <p class="mt-0.5 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">Auditable record of consent actions.</p>
                    <div v-if="patient.consent_events && patient.consent_events.length" class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y text-sm" :class="isDark ? 'divide-[#1B4F8A]' : 'divide-sky-200'">
                            <thead :class="isDark ? 'bg-[#0A2540] text-sky-300' : 'bg-sky-50 text-[#0D47A1]'">
                                <tr>
                                    <th class="px-3 py-2 text-left text-[11px] font-bold uppercase tracking-wider">Action</th>
                                    <th class="px-3 py-2 text-left text-[11px] font-bold uppercase tracking-wider">Date &amp; Time</th>
                                    <th class="px-3 py-2 text-left text-[11px] font-bold uppercase tracking-wider">Recorded By</th>
                                    <th class="px-3 py-2 text-left text-[11px] font-bold uppercase tracking-wider">Notes</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                                <tr v-for="ev in patient.consent_events" :key="ev.id">
                                    <td class="px-3 py-2.5">
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold" :class="ev.action === 'granted' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/40' : 'bg-red-500/20 text-red-300 border border-red-400/40'">
                                            {{ ev.action === 'granted' ? 'Granted' : 'Withdrawn' }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5" :class="isDark ? 'text-sky-100' : 'text-slate-700'">{{ formatDateTime(ev.recorded_at) }}</td>
                                    <td class="px-3 py-2.5" :class="isDark ? 'text-sky-100' : 'text-slate-700'">{{ ev.recorder?.name || 'System/Unknown' }}</td>
                                    <td class="px-3 py-2.5" :class="isDark ? 'text-sky-200/80' : 'text-slate-600'">{{ ev.notes || '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="mt-3 text-sm" :class="isDark ? 'text-sky-200/60' : 'text-slate-500'">No consent actions recorded yet.</p>
                </div>
            </div>

            <!-- Smart Shoe Device -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['px-6 py-4 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Smart Shoe Device</h3>
                    <p class="mt-0.5 text-sm" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">Device assignment and status.</p>
                </div>
                <div class="p-6">
                    <div :class="['rounded-xl border border-dashed px-4 py-8 text-center', isDark ? 'border-[#1B4F8A] bg-[#0A2540]/60' : 'border-sky-300 bg-sky-50']">
                        <p class="text-sm font-bold" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Smart shoe assignments are managed in the Devices section</p>
                        <p class="mt-1 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                            Open <Link :href="route('devices.index')" class="font-semibold text-sky-400 hover:underline">Devices</Link> to assign or view this customer's shoes.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>