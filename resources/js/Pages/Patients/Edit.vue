
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    patient: { type: Object, required: true },
    clinicians: { type: Array, default: () => [] },
    users: { type: Array, default: () => [] },
});

const page = usePage();
const currentUser = computed(() => page.props.auth.user);
const roles = computed(() => currentUser.value?.roles ?? []);
const isAdmin = computed(() => roles.value.includes('admin'));

const toDateInput = (value) => {
    if (!value) return '';
    return String(value).slice(0, 10);
};

const form = useForm({
    name: props.patient.name ?? '',
    birth_date: toDateInput(props.patient.birth_date),
    sex: props.patient.sex ?? '',
    height_cm: props.patient.height_cm ?? '',
    weight_kg: props.patient.weight_kg ?? '',
    notes: props.patient.notes ?? '',
    emergency_contact_name: props.patient.emergency_contact_name ?? '',
    emergency_contact_phone: props.patient.emergency_contact_phone ?? '',
    consent_at: toDateInput(props.patient.consent_at),
    clinician_id: props.patient.clinician_id ? String(props.patient.clinician_id) : '',
    user_id: props.patient.user_id ? String(props.patient.user_id) : '',
});

const submit = () => {
    form.patch(route('patients.update', props.patient.id));
};
</script>

<template>
    <Head title="Edit Patient" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-medium text-indigo-600">Patient Profile</p>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">Edit Patient</h2>
                    <p class="mt-1 text-sm text-gray-500">Update details for {{ patient.name }} ({{ patient.code }}).</p>
                </div>
                <Link :href="route('patients.show', patient.id)" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50">
                    View Profile
                </Link>
            </div>
        </template>

        <div class="py-10">
            <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                    <div class="border-b border-gray-100 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Patient Information</h3>
                        <p class="mt-1 text-sm text-gray-500">Update patient demographics, assignment, and clinical notes.</p>
                    </div>

                    <form class="space-y-6 px-6 py-6" @submit.prevent="submit">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div class="md:col-span-2">
                                <InputLabel for="name" value="Patient Name *" />
                                <TextInput id="name" v-model="form.name" type="text" class="mt-1 block w-full" required autofocus />
                                <InputError class="mt-2" :message="form.errors.name" />
                            </div>

                            <div>
                                <InputLabel for="birth_date" value="Date of Birth" />
                                <TextInput id="birth_date" v-model="form.birth_date" type="date" class="mt-1 block w-full" />
                                <InputError class="mt-2" :message="form.errors.birth_date" />
                            </div>

                            <div>
                                <InputLabel for="sex" value="Sex" />
                                <select id="sex" v-model="form.sex" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Select sex</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                                <InputError class="mt-2" :message="form.errors.sex" />
                            </div>

                            <div>
                                <InputLabel for="height_cm" value="Height (cm)" />
                                <TextInput id="height_cm" v-model="form.height_cm" type="number" step="0.01" min="0" class="mt-1 block w-full" placeholder="e.g. 170" />
                                <InputError class="mt-2" :message="form.errors.height_cm" />
                            </div>

                            <div>
                                <InputLabel for="weight_kg" value="Weight (kg)" />
                                <TextInput id="weight_kg" v-model="form.weight_kg" type="number" step="0.01" min="0" class="mt-1 block w-full" placeholder="e.g. 65" />
                                <InputError class="mt-2" :message="form.errors.weight_kg" />
                            </div>



                            <div>
                                <InputLabel for="clinician_id" value="Assigned Clinician" />
                                <template v-if="isAdmin">
                                    <select id="clinician_id" v-model="form.clinician_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <option value="">Unassigned</option>
                                        <option v-for="clinician in clinicians" :key="clinician.id" :value="String(clinician.id)">
                                            {{ clinician.name }} ({{ clinician.email }})
                                        </option>
                                    </select>
                                </template>
                                <template v-else>
                                    <div class="mt-1 block w-full rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700">
                                        {{ patient.clinician?.name || currentUser?.name || 'Assigned clinician' }}
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500">Clinician assignment is managed by an administrator.</p>
                                </template>
                                <InputError class="mt-2" :message="form.errors.clinician_id" />
                            </div>

                            <div v-if="isAdmin" class="md:col-span-2">
                                <InputLabel for="user_id" value="Associated User Account (Optional)" />
                                <select id="user_id" v-model="form.user_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">No linked account</option>
                                    <option v-for="u in users" :key="u.id" :value="String(u.id)">
                                        {{ u.name }} ({{ u.email }})
                                    </option>
                                </select>
                                <p class="mt-1 text-xs text-gray-500">Optional. Link this patient record to an existing login account.</p>
                                <InputError class="mt-2" :message="form.errors.user_id" />
                            </div>

                            <div class="md:col-span-2 border-t border-gray-100 pt-5">
                                <h3 class="text-base font-semibold text-gray-900">Emergency Contact</h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    These details will be used for emergency SMS notifications if a suspected fall is detected.
                                </p>
                            </div>

                            <div>
                                <InputLabel for="emergency_contact_name" value="Emergency Contact Name" />
                                <TextInput id="emergency_contact_name" v-model="form.emergency_contact_name" type="text" class="mt-1 block w-full" placeholder="e.g. Family member's name" />
                                <InputError class="mt-2" :message="form.errors.emergency_contact_name" />
                            </div>

                            <div>
                                <InputLabel for="emergency_contact_phone" value="Emergency Contact Phone" />
                                <TextInput id="emergency_contact_phone" v-model="form.emergency_contact_phone" type="tel" class="mt-1 block w-full" placeholder="+251912345678" />
                                <InputError class="mt-2" :message="form.errors.emergency_contact_phone" />
                                <p class="mt-1 text-xs text-gray-500">Supported formats: 09XXXXXXXX, 07XXXXXXXX, +2519XXXXXXXX, +2517XXXXXXXX, 2519XXXXXXXX, 2517XXXXXXXX.</p>
                            </div>

                            <div class="md:col-span-2">
                                <InputLabel for="notes" value="Notes" />
                                <textarea id="notes" v-model="form.notes" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Clinical notes, observations, or relevant history..."></textarea>
                                <InputError class="mt-2" :message="form.errors.notes" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-5">
                            <Link :href="route('patients.show', patient.id)">
                                <SecondaryButton type="button">Cancel</SecondaryButton>
                            </Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Update Patient
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>


