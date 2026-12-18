<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    device: {
        type: Object,
        required: true,
    },
});

const toDateTimeLocal = (value) => {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';
    const pad = (n) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
};

const form = useForm({
    serial: props.device.serial ?? '',
    side: props.device.side ?? '',
    firmware_version: props.device.firmware_version ?? '',
    battery_pct: props.device.battery_pct ?? '',
    last_seen_at: toDateTimeLocal(props.device.last_seen_at),
});

const submit = () => {
    form.patch(route('devices.update', props.device.id));
};
</script>

<template>
    <Head title="Edit Device" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-medium text-indigo-600">Device Management</p>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">Edit Device</h2>
                    <p class="mt-1 text-sm text-gray-500">Update details for {{ device.serial }}.</p>
                </div>
                <Link :href="route('devices.show', device.id)" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50">View Device</Link>
            </div>
        </template>

        <div class="py-10">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                    <div class="border-b border-gray-100 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Device Information</h3>
                        <p class="mt-1 text-sm text-gray-500">Update device details. The authentication token hash cannot be edited manually.</p>
                    </div>

                    <form class="space-y-6 px-6 py-6" @submit.prevent="submit">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div class="md:col-span-2">
                                <InputLabel for="serial" value="Serial Number *" />
                                <TextInput id="serial" v-model="form.serial" type="text" class="mt-1 block w-full" required autofocus />
                                <InputError class="mt-2" :message="form.errors.serial" />
                            </div>

                            <div>
                                <InputLabel for="side" value="Shoe Side *" />
                                <select id="side" v-model="form.side" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Select side</option>
                                    <option value="L">Left (L)</option>
                                    <option value="R">Right (R)</option>
                                </select>
                                <InputError class="mt-2" :message="form.errors.side" />
                            </div>

                            <div>
                                <InputLabel for="firmware_version" value="Firmware Version" />
                                <TextInput id="firmware_version" v-model="form.firmware_version" type="text" class="mt-1 block w-full" />
                                <InputError class="mt-2" :message="form.errors.firmware_version" />
                            </div>

                            <div>
                                <InputLabel for="battery_pct" value="Battery Percentage" />
                                <TextInput id="battery_pct" v-model="form.battery_pct" type="number" min="0" max="100" class="mt-1 block w-full" />
                                <InputError class="mt-2" :message="form.errors.battery_pct" />
                            </div>

                            <div>
                                <InputLabel for="last_seen_at" value="Last Communication" />
                                <TextInput id="last_seen_at" v-model="form.last_seen_at" type="datetime-local" class="mt-1 block w-full" />
                                <InputError class="mt-2" :message="form.errors.last_seen_at" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-5">
                            <Link :href="route('devices.show', device.id)">
                                <SecondaryButton type="button">Cancel</SecondaryButton>
                            </Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Update Device
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
