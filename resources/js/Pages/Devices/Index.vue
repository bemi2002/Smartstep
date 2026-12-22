<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    devices: Object,
    filters: Object,
    patients: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const permissions = computed(() => user.value?.permissions ?? []);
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

const safeCustomers = computed(() => Array.isArray(props.patients) ? props.patients : []);

// Search with debounce
const search = ref(props.filters?.search ?? '');
let searchTimer = null;

watch(search, (value) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(route('devices.index'), { search: value || undefined }, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 300);
});

const formatDateTime = (value) => {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';
    return date.toLocaleString();
};

const sideLabel = (side) => ({ L: 'Left (L)', R: 'Right (R)' }[side] ?? side ?? '-');

const connectionStatus = (lastSeenAt) => {
    if (!lastSeenAt) return { label: 'Never connected', className: isDark.value ? 'bg-slate-500/20 text-slate-300 border border-slate-500/30' : 'bg-gray-100 text-gray-700' };
    const last = new Date(lastSeenAt).getTime();
    if (Number.isNaN(last)) return { label: 'Unknown', className: isDark.value ? 'bg-slate-500/20 text-slate-300 border border-slate-500/30' : 'bg-gray-100 text-gray-700' };
    const minutes = (Date.now() - last) / 60000;
    if (minutes <= 10) return { label: 'Online', className: isDark.value ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-green-100 text-green-800' };
    if (minutes <= 60 * 24) return { label: 'Recently seen', className: isDark.value ? 'bg-amber-500/20 text-amber-300 border border-amber-500/40' : 'bg-amber-100 text-amber-800' };
    return { label: 'Offline', className: isDark.value ? 'bg-slate-500/20 text-slate-300 border border-slate-500/30' : 'bg-gray-100 text-gray-700' };
};

const pageLabel = (label) =>
    label.replace('&laquo;', '<<').replace('&raquo;', '>>').replace(/<[^>]*>/g, '').trim();

const deleteDevice = (device) => {
    if (!window.confirm(`Delete device "${device.serial}"? This action cannot be undone.`)) return;
    router.delete(route('devices.destroy', device.id), { preserveScroll: true });
};

// ===== Create / Edit Modal =====
const showModal = ref(false);
const editingDevice = ref(null);

const form = useForm({
    serial: '',
    side: '',
    firmware_version: '',
    battery_pct: '',
    patient_id: '',
});

const openCreate = () => {
    editingDevice.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEdit = (device) => {
    editingDevice.value = device;
    form.serial = device.serial ?? '';
    form.side = device.side ?? '';
    form.firmware_version = device.firmware_version ?? '';
    form.battery_pct = device.battery_pct ?? '';
    form.patient_id = device.patient_id ? String(device.patient_id) : '';
    form.clearErrors();
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    editingDevice.value = null;
    form.reset();
};

const submit = () => {
    if (editingDevice.value) {
        form.patch(route('devices.update', editingDevice.value.id), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('devices.store'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};
</script>

<template>
    <Head title="Device Management" />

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
                    <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Hardware Directory</p>
                    <h2 class="text-2xl font-bold tracking-tight text-white mt-1">Device Management</h2>
                    <p class="mt-1 text-sm text-sky-100/90">Register and manage Smart Step smart shoe devices.</p>
                </div>

                <button
                    v-if="can('create devices')"
                    type="button"
                    @click="openCreate"
                    class="inline-flex items-center justify-center rounded-xl bg-white/20 border border-white/40 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-white/30 transition"
                >
                    + Register Device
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
                                Search devices
                            </label>
                            <input
                                id="search"
                                v-model="search"
                                type="text"
                                placeholder="Search by serial number..."
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                                    isDark
                                        ? 'bg-[#0A2540] border-[#1B4F8A] text-white placeholder-sky-300/40 focus:border-sky-400'
                                        : 'bg-sky-50 border-sky-300 text-slate-900 placeholder-slate-400 focus:border-[#1B9AF7]'
                                ]"
                            />
                        </div>
                        <div :class="['text-sm', isDark ? 'text-sky-200/80' : 'text-slate-600']">
                            <span class="font-bold text-lg" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ devices.total }}</span> total devices
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead :class="isDark ? 'bg-[#0A2540] text-sky-300' : 'bg-sky-50 text-[#0D47A1]'">
                            <tr>
                                <th class="px-4 py-3.5 text-[11px] font-bold uppercase tracking-wider">Serial Number</th>
                                <th class="px-4 py-3.5 text-[11px] font-bold uppercase tracking-wider">Side</th>
                                <th class="px-4 py-3.5 text-[11px] font-bold uppercase tracking-wider">Customer</th>
                                <th class="px-4 py-3.5 text-[11px] font-bold uppercase tracking-wider">Firmware</th>
                                <th class="px-4 py-3.5 text-[11px] font-bold uppercase tracking-wider">Battery</th>
                                <th class="px-4 py-3.5 text-[11px] font-bold uppercase tracking-wider">Connection Status</th>
                                <th class="px-4 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                            <tr v-for="device in devices.data" :key="device.id" :class="isDark ? 'hover:bg-[#0D47A1]/40' : 'hover:bg-sky-50/70'">
                                <td class="whitespace-nowrap px-4 py-3.5 font-bold" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ device.serial }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ sideLabel(device.side) }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-semibold" :class="isDark ? 'text-white' : 'text-slate-900'">
                                    {{ device.patient?.name || 'Unassigned' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">{{ device.firmware_version || '-' }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5" :class="isDark ? 'text-sky-100/80' : 'text-slate-600'">
                                    <span v-if="device.battery_pct !== null && device.battery_pct !== undefined">{{ device.battery_pct }}%</span>
                                    <span v-else>-</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold" :class="connectionStatus(device.last_seen_at).className">
                                        {{ connectionStatus(device.last_seen_at).label }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <div class="flex justify-end items-center gap-2">
                                        <!-- View (Eye Symbol) -->
                                        <Link
                                            :href="route('devices.show', device.id)"
                                            title="View Device"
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
                                        <button
                                            v-if="can('edit devices')"
                                            type="button"
                                            @click="openEdit(device)"
                                            title="Edit Device"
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

                                        <!-- Delete (Trash Symbol) -->
                                        <button
                                            v-if="can('delete devices')"
                                            type="button"
                                            @click="deleteDevice(device)"
                                            title="Delete Device"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-400/40 bg-red-500/15 text-red-300 hover:bg-red-500/25 transition"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="devices.data.length === 0">
                                <td colspan="7" class="px-4 py-10 text-center text-sm" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                                    <p class="font-semibold" :class="isDark ? 'text-white' : 'text-slate-800'">No devices registered yet.</p>
                                    <p class="mt-1">Register a Smart Step shoe device to begin device management.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="devices.links && devices.links.length > 3" :class="['flex flex-col items-center justify-between gap-3 border-t px-4 py-4 sm:flex-row sm:px-6', isDark ? 'border-[#1B4F8A]' : 'border-sky-200']">
                    <p class="text-sm" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        Showing <span class="font-bold text-sky-300">{{ devices.from || 0 }}</span> to
                        <span class="font-bold text-sky-300">{{ devices.to || 0 }}</span> of
                        <span class="font-bold text-sky-300">{{ devices.total }}</span> results
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        <template v-for="(link, index) in devices.links" :key="index">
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

        <!-- ===== CREATE / EDIT MODAL (Teleported to body so it appears above header/sidebar) ===== -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/70 backdrop-blur-sm p-4"
                @click.self="closeModal"
            >
                <div :class="['w-full max-w-lg rounded-2xl border p-6 shadow-2xl max-h-[90vh] overflow-y-auto', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">
                        {{ editingDevice ? 'Edit Device' : 'Register New Device' }}
                    </h3>
                    <p class="mt-1 text-xs" :class="isDark ? 'text-sky-200/70' : 'text-slate-500'">
                        {{ editingDevice ? 'Update device details and customer assignment.' : 'Enter device details. A secure token will be generated on save.' }}
                    </p>

                    <form @submit.prevent="submit" class="mt-4 space-y-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Serial Number *</label>
                            <input
                                v-model="form.serial"
                                type="text"
                                required
                                autofocus
                                placeholder="e.g. SS-LEFT-0001"
                                :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']"
                            />
                            <p v-if="form.errors.serial" class="mt-1 text-xs text-red-400">{{ form.errors.serial }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Shoe Side *</label>
                                <select
                                    v-model="form.side"
                                    required
                                    :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']"
                                >
                                    <option value="">Select side</option>
                                    <option value="L">Left (L)</option>
                                    <option value="R">Right (R)</option>
                                </select>
                                <p v-if="form.errors.side" class="mt-1 text-xs text-red-400">{{ form.errors.side }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Firmware Version</label>
                                <input
                                    v-model="form.firmware_version"
                                    type="text"
                                    placeholder="e.g. 1.0.0"
                                    :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']"
                                />
                                <p v-if="form.errors.firmware_version" class="mt-1 text-xs text-red-400">{{ form.errors.firmware_version }}</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Battery % (Optional)</label>
                            <input
                                v-model="form.battery_pct"
                                type="number"
                                min="0"
                                max="100"
                                placeholder="0 - 100"
                                :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']"
                            />
                            <p v-if="form.errors.battery_pct" class="mt-1 text-xs text-red-400">{{ form.errors.battery_pct }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Assigned Customer</label>
                            <select
                                v-model="form.patient_id"
                                :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']"
                            >
                                <option value="">Unassigned</option>
                                <option v-for="customer in safeCustomers" :key="customer.id" :value="String(customer.id)">
                                    {{ customer.name }} ({{ customer.code }})
                                </option>
                            </select>
                            <p v-if="form.errors.patient_id" class="mt-1 text-xs text-red-400">{{ form.errors.patient_id }}</p>
                        </div>

                        <div v-if="!editingDevice" class="rounded-xl border border-amber-400/40 bg-amber-500/15 px-4 py-3 text-xs text-amber-300">
                            A device authentication token will be generated on save and shown only once.
                        </div>

                        <div class="flex justify-end gap-3 pt-4">
                            <button
                                type="button"
                                @click="closeModal"
                                :class="['px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider border', isDark ? 'bg-[#0A2540] text-sky-200 border-[#1B4F8A]' : 'bg-slate-100 text-slate-700 border-slate-300']"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider text-white shadow-lg transition hover:brightness-110 bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8]"
                            >
                                {{ form.processing ? 'Saving...' : (editingDevice ? 'Update Device' : 'Register Device') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </AuthenticatedLayout>
</template>