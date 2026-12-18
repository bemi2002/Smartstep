<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    device: {
        type: Object,
        required: true,
    },
    deviceToken: {
        type: String,
        default: null,
    },
});

const page = usePage();
const permissions = computed(() => page.props.auth.user?.permissions ?? []);
const can = (permission) => permissions.value.includes(permission);
const copied = ref(false);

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

const copyToken = async () => {
    if (!props.deviceToken) return;
    try {
        await navigator.clipboard.writeText(props.deviceToken);
        copied.value = true;
        setTimeout(() => { copied.value = false; }, 2000);
    } catch {
        copied.value = false;
    }
};

const regenerateToken = () => {
    if (!window.confirm(`Regenerate the authentication token for "${props.device.serial}"? The current token will stop working immediately.`)) {
        return;
    }
    router.post(route('devices.regenerate-token', props.device.id), {}, { preserveScroll: true });
};

const deleteDevice = () => {
    if (!window.confirm(`Delete device "${props.device.serial}"? This action cannot be undone.`)) {
        return;
    }
    router.delete(route('devices.destroy', props.device.id));
};
</script>

<template>
    <Head :title="`Device: ${device.serial}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-medium text-indigo-600">Device Details</p>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ device.serial }}</h2>
                    <p class="mt-1 text-sm text-gray-500">SMARTSTEP smart shoe device information.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <Link :href="route('devices.index')" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50">Back to List</Link>
                    <Link v-if="can('edit devices')" :href="route('devices.edit', device.id)" class="inline-flex items-center rounded-md border border-transparent bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-500">Edit Device</Link>
                    <button v-if="can('delete devices')" type="button" class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-red-700 hover:bg-red-100" @click="deleteDevice">Delete</button>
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

                <div v-if="deviceToken" class="rounded-xl border border-amber-300 bg-amber-50 p-5 shadow-sm">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-amber-900">Device Authentication Token (shown once)</h3>
                            <p class="mt-1 text-sm text-amber-800">
                                Copy and securely save this token now. For security, it will <span class="font-semibold">not be shown again</span> and the server only stores a hash.
                            </p>
                        </div>
                        <button type="button" class="inline-flex items-center rounded-md border border-amber-300 bg-white px-3 py-2 text-xs font-semibold uppercase tracking-widest text-amber-900 hover:bg-amber-100" @click="copyToken">
                            {{ copied ? 'Copied' : 'Copy Token' }}
                        </button>
                    </div>
                    <div class="mt-4 overflow-x-auto rounded-md border border-amber-200 bg-white px-4 py-3 font-mono text-sm text-gray-900">
                        {{ deviceToken }}
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100 lg:col-span-2">
                        <div class="border-b border-gray-100 px-6 py-4">
                            <h3 class="text-base font-semibold text-gray-900">Device Information</h3>
                            <p class="mt-1 text-sm text-gray-500">Registered smart shoe device details and status.</p>
                        </div>
                        <dl class="grid grid-cols-1 gap-x-6 gap-y-5 px-6 py-6 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Serial Number</dt>
                                <dd class="mt-1 text-sm font-semibold text-gray-900">{{ device.serial }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Shoe Side</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ sideLabel(device.side) }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Firmware Version</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ device.firmware_version || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Battery Percentage</dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    <span v-if="device.battery_pct !== null && device.battery_pct !== undefined">{{ device.battery_pct }}%</span>
                                    <span v-else>-</span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Last Seen</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ formatDateTime(device.last_seen_at) }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Connection Status</dt>
                                <dd class="mt-1">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium" :class="connectionStatus(device.last_seen_at).className">
                                        {{ connectionStatus(device.last_seen_at).label }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Registered At</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ formatDateTime(device.created_at) }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Last Updated</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ formatDateTime(device.updated_at) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="space-y-6">
                        <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                            <div class="border-b border-gray-100 px-6 py-4">
                                <h3 class="text-base font-semibold text-gray-900">Device Security</h3>
                                <p class="mt-1 text-sm text-gray-500">Authentication token management.</p>
                            </div>
                            <div class="px-6 py-5">
                                <p class="text-sm text-gray-600">The device token is stored securely as a hash and cannot be viewed.</p>
                                <p class="mt-2 text-xs text-gray-500">If the token is lost or compromised, generate a new one. The old token will be invalidated immediately.</p>
                                <div class="mt-4">
                                    <SecondaryButton v-if="can('edit devices')" type="button" @click="regenerateToken">
                                        Regenerate Token
                                    </SecondaryButton>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                            <div class="border-b border-gray-100 px-6 py-4">
                                <h3 class="text-base font-semibold text-gray-900">Device Activity</h3>
                                <p class="mt-1 text-sm text-gray-500">Future telemetry and communication logs.</p>
                            </div>
                            <div class="px-6 py-5">
                                <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 px-4 py-6 text-center">
                                    <p class="text-sm font-medium text-gray-700">No telemetry data yet</p>
                                    <p class="mt-1 text-xs text-gray-500">Device telemetry and activity history will appear here when available.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
