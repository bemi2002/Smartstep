<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    patients: Object,
    filters: Object,
    clinicians: { type: Array, default: () => [] },
    users: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const permissions = computed(() => user.value?.permissions ?? []);
const can = (permission) => permissions.value.includes(permission);
const isAdmin = computed(() => (user.value?.roles ?? []).includes('admin'));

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

// Search with debounce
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
    if (!window.confirm(`Delete customer "${patient.name}" (${patient.code})? This action cannot be undone.`)) return;
    router.delete(route('patients.destroy', patient.id), { preserveScroll: true });
};

// ===== Create / Edit Modal =====
const showModal = ref(false);
const editingPatient = ref(null);

const toDateInput = (value) => {
    if (!value) return '';
    return String(value).slice(0, 10);
};

const form = useForm({
    name: '',
    birth_date: '',
    sex: '',
    height_cm: '',
    weight_kg: '',
    notes: '',
    emergency_contact_name: '',
    emergency_contact_phone: '',
    clinician_id: '',
    user_id: '',
});

const openCreate = () => {
    editingPatient.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEdit = (patient) => {
    editingPatient.value = patient;
    form.name = patient.name ?? '';
    form.birth_date = toDateInput(patient.birth_date);
    form.sex = patient.sex ?? '';
    form.height_cm = patient.height_cm ?? '';
    form.weight_kg = patient.weight_kg ?? '';
    form.notes = patient.notes ?? '';
    form.emergency_contact_name = patient.emergency_contact_name ?? '';
    form.emergency_contact_phone = patient.emergency_contact_phone ?? '';
    form.clinician_id = patient.clinician_id ? String(patient.clinician_id) : '';
    form.user_id = patient.user_id ? String(patient.user_id) : '';
    form.clearErrors();
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    editingPatient.value = null;
    form.reset();
};

const submit = () => {
    if (editingPatient.value) {
        form.patch(route('patients.update', editingPatient.value.id), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('patients.store'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};
</script>

<template>
    <Head title="Customer Management" />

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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Directory</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">Customer Management</h2>
                    <p class="mt-1 text-sm text-sky-100/90">Register, review, and manage customer records.</p>
                </div>

                <button
                    v-if="can('create patients')"
                    type="button"
                    @click="openCreate"
                    class="inline-flex items-center justify-center rounded-xl bg-white/20 border border-white/40 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-white/30 transition"
                >
                    + Register Customer
                </button>
            </div>

            <!-- Flash Messages -->
            <div v-if="$page.props.flash?.success" class="rounded-xl border border-emerald-400/40 bg-emerald-500/15 px-4 py-3 text-sm text-emerald-300">
                {{ $page.props.flash.success }}
            </div>
            <div v-if="$page.props.flash?.error" class="rounded-xl border border-red-400/40 bg-red-500/15 px-4 py-3 text-sm text-red-300">
                {{ $page.props.flash.error }}
            </div>

            <!-- Table Card -->
            <div :class="['rounded-2xl border shadow-xl overflow-hidden', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <div :class="['p-4 sm:p-6 border-b', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div class="w-full sm:max-w-sm">
                            <label for="search" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                                Search customers
                            </label>
                            <input
                                id="search"
                                v-model="search"
                                type="text"
                                placeholder="Search by name or code..."
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white placeholder-sky-300/40 focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 placeholder-slate-400 focus:border-[#1B9AF7]'
                                ]"
                            />
                        </div>
                        <div :class="['text-sm', isDark ? 'text-sky-200/80' : 'text-slate-600']">
                            <span class="font-bold text-lg" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ patients.total }}</span> total customers
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead :class="isDark ? 'bg-[#0A2540] text-sky-300' : 'bg-sky-50 text-[#0D47A1]'">
                            <tr>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Customer Code</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Customer Name</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Date of Birth</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Sex</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Assigned Doctor</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Registration Date</th>
                                <th class="px-4 py-3 text-right text-[11px] font-bold uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                            <tr v-for="patient in patients.data" :key="patient.id" :class="isDark ? 'hover:bg-[#0D47A1]/40' : 'hover:bg-sky-50/70'">
                                <td class="whitespace-nowrap px-4 py-3.5 font-bold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ patient.code }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">{{ patient.name }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ formatDate(patient.birth_date) }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 capitalize" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ patient.sex || '-' }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ patient.clinician?.name || 'Unassigned' }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ formatDate(patient.created_at) }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <div class="flex justify-end items-center gap-2">
                                        <!-- View -->
                                        <Link
                                            :href="route('patients.show', patient.id)"
                                            title="View Customer"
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

                                        <!-- Edit -->
                                        <button
                                            v-if="can('edit patients')"
                                            type="button"
                                            @click="openEdit(patient)"
                                            title="Edit Customer"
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
                                        </button>

                                        <!-- Delete -->
                                        <button
                                            v-if="can('delete patients')"
                                            type="button"
                                            @click="deletePatient(patient)"
                                            title="Delete Customer"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-400/40 bg-red-500/15 text-red-300 hover:bg-red-500/25 transition"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="patients.data.length === 0">
                                <td colspan="7" class="px-4 py-10 text-center text-sm" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                                    No customers found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="patients.links && patients.links.length > 3" :class="['flex flex-col items-center justify-between gap-3 border-t px-4 py-4 sm:flex-row sm:px-6', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <p class="text-sm" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        Showing <span class="font-bold text-sky-300">{{ patients.from || 0 }}</span> to
                        <span class="font-bold text-sky-300">{{ patients.to || 0 }}</span> of
                        <span class="font-bold text-sky-300">{{ patients.total }}</span> results
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        <template v-for="(link, index) in patients.links" :key="index">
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
                            <span v-else class="rounded-lg px-3 py-1.5 text-xs opacity-40">{{ pageLabel(link.label) }}</span>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== CREATE / EDIT MODAL (Teleported above layout) ===== -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/70 backdrop-blur-sm p-4"
                @click.self="closeModal"
            >
                <div :class="['w-full max-w-2xl rounded-2xl border p-6 shadow-2xl max-h-[90vh] overflow-y-auto', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">
                        {{ editingPatient ? 'Edit Customer' : 'Register New Customer' }}
                    </h3>
                    <p class="mt-1 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        {{ editingPatient ? 'Update customer details.' : 'Enter customer details. Code is generated automatically.' }}
                    </p>

                    <form @submit.prevent="submit" class="mt-4 space-y-4">
                        <!-- Name -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Customer Name *</label>
                            <input v-model="form.name" type="text" required autofocus :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']" />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-red-400">{{ form.errors.name }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- DOB -->
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Date of Birth</label>
                                <input v-model="form.birth_date" type="date" :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']" />
                                <p v-if="form.errors.birth_date" class="mt-1 text-xs text-red-400">{{ form.errors.birth_date }}</p>
                            </div>

                            <!-- Sex -->
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Sex</label>
                                <select v-model="form.sex" :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']">
                                    <option value="">Select sex</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                                <p v-if="form.errors.sex" class="mt-1 text-xs text-red-400">{{ form.errors.sex }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Height -->
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Height (cm)</label>
                                <input v-model="form.height_cm" type="number" step="0.01" min="0" placeholder="e.g. 170" :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']" />
                                <p v-if="form.errors.height_cm" class="mt-1 text-xs text-red-400">{{ form.errors.height_cm }}</p>
                            </div>

                            <!-- Weight -->
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Weight (kg)</label>
                                <input v-model="form.weight_kg" type="number" step="0.01" min="0" placeholder="e.g. 65" :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']" />
                                <p v-if="form.errors.weight_kg" class="mt-1 text-xs text-red-400">{{ form.errors.weight_kg }}</p>
                            </div>
                        </div>

                        <!-- Clinician -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Assigned Clinician</label>
                            <template v-if="isAdmin">
                                <select v-model="form.clinician_id" :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']">
                                    <option value="">Unassigned</option>
                                    <option v-for="c in clinicians" :key="c.id" :value="String(c.id)">{{ c.name }} ({{ c.email }})</option>
                                </select>
                            </template>
                            <template v-else>
                                <div :class="['w-full rounded-xl px-4 py-2.5 text-sm border', isDark ? 'bg-[#0A2540]/70 border-[#1B4F8A] text-sky-200' : 'bg-sky-100 border-sky-200 text-[#0D47A1]']">
                                    {{ user?.name }} (you)
                                </div>
                            </template>
                            <p v-if="form.errors.clinician_id" class="mt-1 text-xs text-red-400">{{ form.errors.clinician_id }}</p>
                        </div>

                        <!-- Linked User -->
                        <div v-if="isAdmin">
                            <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Link Existing User Account (Optional)</label>
                            <select v-model="form.user_id" :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']">
                                <option value="">No linked account</option>
                                <option v-for="u in users" :key="u.id" :value="String(u.id)">{{ u.name }} ({{ u.email }})</option>
                            </select>
                            <p v-if="form.errors.user_id" class="mt-1 text-xs text-red-400">{{ form.errors.user_id }}</p>
                        </div>

                        <!-- Emergency Contact -->
                        <div :class="['border-t pt-4', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                            <h4 :class="['text-sm font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Emergency Contact</h4>
                            <p class="mt-0.5 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">Used for emergency SMS notifications on suspected falls.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Contact Name</label>
                                <input v-model="form.emergency_contact_name" type="text" placeholder="Family member's name" :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']" />
                                <p v-if="form.errors.emergency_contact_name" class="mt-1 text-xs text-red-400">{{ form.errors.emergency_contact_name }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Contact Phone</label>
                                <input v-model="form.emergency_contact_phone" type="tel" placeholder="+251912345678" :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']" />
                                <p v-if="form.errors.emergency_contact_phone" class="mt-1 text-xs text-red-400">{{ form.errors.emergency_contact_phone }}</p>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Notes</label>
                            <textarea v-model="form.notes" rows="3" placeholder="Clinical notes, observations, or relevant history..." :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']"></textarea>
                            <p v-if="form.errors.notes" class="mt-1 text-xs text-red-400">{{ form.errors.notes }}</p>
                        </div>

                        <div class="flex justify-end gap-3 pt-4">
                            <button type="button" @click="closeModal" :class="['px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider border', isDark ? 'bg-[#0A2540] text-sky-200 border-[#1B4F8A]' : 'bg-slate-100 text-slate-700 border-slate-300']">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider text-white shadow-lg transition hover:brightness-110 bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8]">
                                {{ form.processing ? 'Saving...' : (editingPatient ? 'Update Customer' : 'Register Customer') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </AuthenticatedLayout>
</template>