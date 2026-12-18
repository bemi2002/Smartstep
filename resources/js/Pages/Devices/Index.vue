<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    devices: Object,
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
    if (!lastSeenAt) return { label: 'Never connected', className: 'bg-gray-100 text-gray-700' };
    const last = new Date(lastSeenAt).getTime();
    if (Number.isNaN(last)) return { label: 'Unknown', className: 'bg-gray-100 text-gray-700' };
    const minutes = (Date.now() - last) / 60000;
    if (minutes <= 10) return { label: 'Online', className: 'bg-green-100 text-green-800' };
    if (minutes <= 60 * 24) return { label: 'Recently seen', className: 'bg-amber-100 text-amber-800' };
    return { label: 'Offline', className: 'bg-gray-100 text-gray-700' };
};

const pageLabel = (label) =>
    label.replace('&laquo;', '<<').replace('&raquo;', '>>').replace(/<[^>]*>/g, '').trim();

const deleteDevice = (device) => {
    if (!window.confirm(`Delete device "${device.serial}"? This action cannot be undone.`)) {
        return;
    }
    router.delete(route('devices.destroy', device.id), { preserveScroll: true });
};
</script>

<template>
    <Head title="Device Management" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">Device Management</h2>
                    <p class="mt-1 text-sm text-gray-500">Register and manage SMARTSTEP smart shoe devices.</p>
                </div>
                <Link v-if="can('create devices')" :href="route('devices.create')">
                    <PrimaryButton type="button">Register New Device</PrimaryButton>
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
                                <InputLabel for="search" value="Search devices" />
                                <TextInput
                                    id="search"
                                    v-model="search"
                                    type="text"
                                    class="mt-1 block w-full"
                                    placeholder="Search by serial number..."
                                />
                            </div>
                            <div class="text-sm text-gray-500">
                                <span class="font-medium text-gray-700">{{ devices.total }}</span> total devices
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Serial Number</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Shoe Side</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Firmware</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Battery</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Connection Status</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Last Communication</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="device in devices.data" :key="device.id" class="hover:bg-gray-50/70">
                                    <td class="whitespace-nowrap px-4 py-3 text-sm font-medium text-gray-900">{{ device.serial }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ sideLabel(device.side) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ device.firmware_version || '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">
                                        <span v-if="device.battery_pct !== null && device.battery_pct !== undefined">{{ device.battery_pct }}%</span>
                                        <span v-else>-</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium" :class="connectionStatus(device.last_seen_at).className">
                                            {{ connectionStatus(device.last_seen_at).label }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ formatDateTime(device.last_seen_at) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                                        <div class="flex justify-end gap-2">
                                            <Link :href="route('devices.show', device.id)" class="inline-flex items-center rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">View</Link>
                                            <Link v-if="can('edit devices')" :href="route('devices.edit', device.id)" class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100">Edit</Link>
                                            <button v-if="can('delete devices')" type="button" class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100" @click="deleteDevice(device)">Delete</button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="devices.data.length === 0">
                                    <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-500">
                                        <p class="font-medium text-gray-700">No devices registered yet.</p>
                                        <p class="mt-1">Register a SMARTSTEP shoe device to begin device management.</p>
                                        <Link v-if="can('create devices')" :href="route('devices.create')" class="mt-3 inline-flex font-medium text-indigo-600 hover:text-indigo-500">Register the first device</Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="devices.links && devices.links.length > 3" class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-4 py-4 sm:flex-row sm:px-6">
                        <p class="text-sm text-gray-500">
                            Showing <span class="font-medium text-gray-700">{{ devices.from || 0 }}</span> to
                            <span class="font-medium text-gray-700">{{ devices.to || 0 }}</span> of
                            <span class="font-medium text-gray-700">{{ devices.total }}</span> results
                        </p>
                        <div class="flex flex-wrap gap-1">
                            <template v-for="(link, index) in devices.links" :key="index">
                                <Link v-if="link.url" :href="link.url" preserve-scroll class="rounded-md px-3 py-1.5 text-sm" :class="link.active ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-100'">{{ pageLabel(link.label) }}</Link>
                                <span v-else class="rounded-md px-3 py-1.5 text-sm text-gray-400">{{ pageLabel(link.label) }}</span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
