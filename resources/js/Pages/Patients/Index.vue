<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    patients: Object,
    filters: Object,
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const permissions = computed(() => user.value?.permissions ?? []);
const can = (permission) => permissions.value.includes(permission);

const search = ref(props.filters?.search ?? '');
let searchTimer = null;

watch(search, (value) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(route('patients.index'), { search: value || undefined }, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 300);
});

const formatDate = (value) => {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';
    return date.toLocaleDateString();
};

const pageLabel = (label) =>
    label.replace('&laquo;', '<<').replace('&raquo;', '>>').replace(/<[^>]*>/g, '').trim();

const deletePatient = (patient) => {
    if (!window.confirm(`Delete patient "${patient.name}" (${patient.code})? This action cannot be undone.`)) {
        return;
    }

    router.delete(route('patients.destroy', patient.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Patient Management" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">Patient Management</h2>
                    <p class="mt-1 text-sm text-gray-500">Register, review, and manage patient records.</p>
                </div>
                <Link v-if="can('create patients')" :href="route('patients.create')">
                    <PrimaryButton type="button">Register Patient</PrimaryButton>
                </Link>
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

                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                    <div class="border-b border-gray-100 p-4 sm:p-6">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div class="w-full sm:max-w-sm">
                                <InputLabel for="search" value="Search patients" />
                                <TextInput
                                    id="search"
                                    v-model="search"
                                    type="text"
                                    class="mt-1 block w-full"
                                    placeholder="Search by name or code..."
                                />
                            </div>
                            <div class="text-sm text-gray-500">
                                <span class="font-medium text-gray-700">{{ patients.total }}</span> total patients
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Patient Code</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Patient Name</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Date of Birth</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Sex</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Assigned Doctor</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Registration Date</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="patient in patients.data" :key="patient.id" class="hover:bg-gray-50/70">
                                    <td class="whitespace-nowrap px-4 py-3 text-sm font-medium text-gray-900">{{ patient.code }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">
                                        <div class="font-medium text-gray-900">{{ patient.name }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ formatDate(patient.birth_date) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600 capitalize">{{ patient.sex || '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">
                                        {{ patient.clinician?.name || 'Unassigned' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ formatDate(patient.created_at) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                                        <div class="flex justify-end gap-2">
                                            <Link
                                                :href="route('patients.show', patient.id)"
                                                class="inline-flex items-center rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50"
                                            >
                                                View
                                            </Link>
                                            <Link
                                                v-if="can('edit patients')"
                                                :href="route('patients.edit', patient.id)"
                                                class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100"
                                            >
                                                Edit
                                            </Link>
                                            <button
                                                v-if="can('delete patients')"
                                                type="button"
                                                class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100"
                                                @click="deletePatient(patient)"
                                            >
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="patients.data.length === 0">
                                    <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-500">
                                        No patients found.
                                        <span v-if="can('create patients')">
                                            <Link :href="route('patients.create')" class="font-medium text-indigo-600 hover:text-indigo-500">Register the first patient</Link>.
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="patients.links && patients.links.length > 3" class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-4 py-4 sm:flex-row sm:px-6">
                        <p class="text-sm text-gray-500">
                            Showing <span class="font-medium text-gray-700">{{ patients.from || 0 }}</span> to
                            <span class="font-medium text-gray-700">{{ patients.to || 0 }}</span> of
                            <span class="font-medium text-gray-700">{{ patients.total }}</span> results
                        </p>
                        <div class="flex flex-wrap gap-1">
                            <template v-for="(link, index) in patients.links" :key="index">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    preserve-scroll
                                    class="rounded-md px-3 py-1.5 text-sm"
                                    :class="link.active ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-100'"
                                >
                                    {{ pageLabel(link.label) }}
                                </Link>
                                <span v-else class="rounded-md px-3 py-1.5 text-sm text-gray-400">
                                    {{ pageLabel(link.label) }}
                                </span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
