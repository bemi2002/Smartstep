<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    patient: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const permissions = computed(() => page.props.auth.user?.permissions ?? []);
const can = (permission) => permissions.value.includes(permission);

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
    if (consentStatus.value === 'granted') return 'bg-green-100 text-green-800 ring-green-200';
    if (consentStatus.value === 'withdrawn') return 'bg-red-100 text-red-800 ring-red-200';
    return 'bg-amber-100 text-amber-800 ring-amber-200';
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
    if (!window.confirm(`Delete patient "${props.patient.name}" (${props.patient.code})? This action cannot be undone.`)) {
        return;
    }

    router.delete(route('patients.destroy', props.patient.id));
};
</script>

<template>
    <Head :title="`Patient: ${patient.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-medium text-green-700">Patient Profile</p>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ patient.name }}</h2>
                    <p class="mt-1 text-sm text-gray-500">Patient Code: <span class="font-medium text-gray-700">{{ patient.code }}</span></p>
                </div>
                <div class="flex items-center gap-3">
                    <Link
                        :href="route('patients.index')"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50"
                    >
                        Back to List
                    </Link>
                    <Link
                        v-if="can('edit patients')"
                        :href="route('patients.edit', patient.id)"
                        class="inline-flex items-center rounded-md border border-transparent bg-green-700 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-green-600"
                    >
                        Edit Patient
                    </Link>
                    <button
                        v-if="can('delete patients')"
                        type="button"
                        class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-red-700 hover:bg-red-100"
                        @click="deletePatient"
                    >
                        Delete
                    </button>
                </div>
            </div>
        </template>

        <div class="py-10">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div v-if="$page.props.flash?.success" class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ $page.props.flash.success }}
                </div>
                <div v-if="$page.props.flash?.error" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    {{ $page.props.flash.error }}
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100 lg:col-span-2">
                        <div class="border-b border-gray-100 px-6 py-4">
                            <h3 class="text-base font-semibold text-gray-900">Personal Information</h3>
                            <p class="mt-1 text-sm text-gray-500">Core patient demographics and clinical details.</p>
                        </div>
                        <dl class="grid grid-cols-1 gap-x-6 gap-y-5 px-6 py-6 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Patient Name</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ patient.name }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Patient Code</dt>
                                <dd class="mt-1 text-sm font-semibold text-gray-900">{{ patient.code }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Date of Birth</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ formatDate(patient.birth_date) }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Sex</dt>
                                <dd class="mt-1 text-sm capitalize text-gray-900">{{ patient.sex || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Height</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ display(patient.height_cm, ' cm') }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Weight</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ display(patient.weight_kg, ' kg') }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Registration Date</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ formatDate(patient.created_at) }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-sm font-medium text-gray-500">Notes</dt>
                                <dd class="mt-1 whitespace-pre-line rounded-md bg-gray-50 px-3 py-2 text-sm text-gray-900">
                                    {{ patient.notes || 'No notes recorded.' }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="space-y-6">
                        <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                            <div class="border-b border-gray-100 px-6 py-4">
                                <h3 class="text-base font-semibold text-gray-900">Care Assignment</h3>
                            </div>
                            <div class="space-y-4 px-6 py-5">
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Assigned Clinician</p>
                                    <p class="mt-1 text-sm text-gray-900">{{ patient.clinician?.name || 'Unassigned' }}</p>
                                    <p v-if="patient.clinician?.email" class="text-xs text-gray-500">{{ patient.clinician.email }}</p>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Linked User Account</p>
                                    <p class="mt-1 text-sm text-gray-900">{{ patient.user?.name || 'No linked account' }}</p>
                                    <p v-if="patient.user?.email" class="text-xs text-gray-500">{{ patient.user.email }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                            <div class="border-b border-gray-100 px-6 py-4">
                                <h3 class="text-base font-semibold text-gray-900">Emergency Contact</h3>
                                <p class="mt-1 text-sm text-gray-500">Contact for suspected fall notifications.</p>
                            </div>
                            <div class="space-y-4 px-6 py-5">
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Contact Name</p>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ emergencyName || 'Not registered' }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Phone Number</p>
                                    <p class="mt-1 text-sm text-gray-900">
                                        <a
                                            v-if="emergencyPhone"
                                            :href="`tel:${emergencyPhone}`"
                                            class="font-medium text-green-700 hover:text-green-800"
                                        >
                                            {{ emergencyPhone }}
                                        </a>
                                        <span v-else>Not registered</span>
                                    </p>
                                    <p v-if="emergencyPhone && !hasValidPhone" class="mt-1 text-xs text-red-700">This number is not a supported Ethiopian format.</p>
                                </div>
                                <div v-if="!emergencyName || !emergencyPhone" class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2">
                                    <p class="text-xs text-amber-800">
                                        Emergency contact information is incomplete. A valid name and phone number are required before emergency SMS can be sent.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Consent & SMS eligibility -->
                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                    <div class="border-b border-gray-100 px-6 py-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Emergency SMS Consent</h3>
                            <p class="mt-1 text-sm text-gray-500">Explicit patient consent is required before any emergency SMS is sent. Entering a contact number does not grant consent.</p>
                        </div>
                        <span class="inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-semibold ring-1" :class="consentBadgeClass">
                            {{ consentLabel }}
                        </span>
                    </div>
                    <div class="grid grid-cols-1 gap-6 px-6 py-6 lg:grid-cols-3">
                        <div class="space-y-4">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Consent Status</p>
                                <p class="mt-1 text-sm text-gray-900">{{ consentLabel }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-500">Consent Granted At</p>
                                <p class="mt-1 text-sm text-gray-900">{{ formatDateTime(patient.consent_at) }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-500">Consent Withdrawn At</p>
                                <p class="mt-1 text-sm text-gray-900">{{ formatDateTime(patient.consent_withdrawn_at) }}</p>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <p class="text-sm font-medium text-gray-500">Emergency SMS Eligibility</p>
                            <div class="rounded-lg border p-4" :class="smsEligible ? 'border-green-200 bg-green-50' : 'border-amber-200 bg-amber-50'">
                                <p class="text-sm font-semibold" :class="smsEligible ? 'text-green-800' : 'text-amber-800'">
                                    {{ smsEligible ? 'Eligible (when SMS alerts are enabled)' : 'Not eligible for emergency SMS' }}
                                </p>
                                <ul class="mt-2 space-y-1 text-xs" :class="smsEligible ? 'text-green-800' : 'text-amber-800'">
                                    <li>{{ patient.has_current_consent ? '✓' : '•' }} Current consent: {{ patient.has_current_consent ? 'granted' : 'missing/withdrawn' }}</li>
                                    <li>{{ emergencyName ? '✓' : '•' }} Emergency contact name: {{ emergencyName ? 'present' : 'missing' }}</li>
                                    <li>{{ hasValidPhone ? '✓' : '•' }} Valid emergency phone: {{ hasValidPhone ? 'present' : 'missing/invalid' }}</li>
                                    <li>{{ smsEnabled ? '✓' : '•' }} SMS alerts system setting: {{ smsEnabled ? 'enabled' : 'disabled (safe default)' }}</li>
                                </ul>
                                <p class="mt-2 text-xs" :class="smsEligible ? 'text-green-700' : 'text-amber-700'">
                                    Real SMS is sent only for authenticated device-detected suspected falls when all conditions are met. Dashboard simulations never send SMS.
                                </p>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <p class="text-sm font-medium text-gray-500">Manage Consent</p>
                            <div v-if="can('edit patients')" class="flex flex-wrap gap-3">
                                <button
                                    type="button"
                                    class="inline-flex items-center rounded-md bg-green-700 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-green-600 disabled:cursor-not-allowed disabled:opacity-50"
                                    :disabled="!emergencyName || !hasValidPhone"
                                    @click="grantConsent"
                                >
                                    {{ patient.has_current_consent ? 'Reconfirm Consent' : 'Record Consent Granted' }}
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-red-700 hover:bg-red-100 disabled:cursor-not-allowed disabled:opacity-50"
                                    :disabled="consentStatus === 'missing'"
                                    @click="withdrawConsent"
                                >
                                    Withdraw Consent
                                </button>
                            </div>
                            <p v-else class="text-xs text-gray-500">You do not have permission to change consent.</p>
                            <p v-if="(!emergencyName || !hasValidPhone) && can('edit patients')" class="text-xs text-amber-700">
                                Add a valid emergency contact name and Ethiopian phone number before recording consent.
                            </p>
                            <p class="text-xs text-gray-500">Recording consent saves the exact date and time. Withdrawing consent prevents any future emergency SMS for this patient.</p>
                        </div>
                    </div>

                    <div class="border-t border-gray-100 px-6 py-5">
                        <h4 class="text-sm font-semibold text-gray-900">Consent History</h4>
                        <p class="mt-1 text-xs text-gray-500">Auditable record of consent actions.</p>
                        <div v-if="patient.consent_events && patient.consent_events.length" class="mt-4 overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-100 text-sm">
                                <thead class="bg-green-50 text-left text-xs font-semibold uppercase tracking-wide text-green-900">
                                    <tr>
                                        <th class="px-3 py-2">Action</th>
                                        <th class="px-3 py-2">Date &amp; Time</th>
                                        <th class="px-3 py-2">Recorded By</th>
                                        <th class="px-3 py-2">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr v-for="ev in patient.consent_events" :key="ev.id">
                                        <td class="px-3 py-2">
                                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="ev.action === 'granted' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                                                {{ ev.action === 'granted' ? 'Granted' : 'Withdrawn' }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 text-gray-700">{{ formatDateTime(ev.recorded_at) }}</td>
                                        <td class="px-3 py-2 text-gray-700">{{ ev.recorder?.name || 'System/Unknown' }}</td>
                                        <td class="px-3 py-2 text-gray-600">{{ ev.notes || '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p v-else class="mt-3 text-sm text-gray-500">No consent actions recorded yet.</p>
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                    <div class="border-b border-gray-100 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Smart Shoe Device</h3>
                        <p class="mt-1 text-sm text-gray-500">Future device assignment and status.</p>
                    </div>
                    <div class="px-6 py-5">
                        <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 px-4 py-6 text-center">
                            <p class="text-sm font-medium text-gray-700">No device information yet</p>
                            <p class="mt-1 text-xs text-gray-500">Assigned smart shoe device details will appear here.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
