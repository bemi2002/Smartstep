<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    serial: '',
    side: '',
    firmware_version: '',
    battery_pct: '',
    last_seen_at: '',
});

const submit = () => {
    form.post(route('devices.store'));
};
</script>

<template>
    <Head title="Register Device" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Register New Device</h2>
                <p class="mt-1 text-sm text-gray-500">Add a SMARTSTEP smart shoe device to the system.</p>
            </div>
        </template>

        <div class="py-10">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                    <div class="border-b border-gray-100 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Device Information</h3>
                        <p class="mt-1 text-sm text-gray-500">Enter the device details. A secure authentication token will be generated after registration.</p>
                    </div>

                    <form class="space-y-6 px-6 py-6" @submit.prevent="submit">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div class="md:col-span-2">
                                <InputLabel for="serial" value="Serial Number *" />
                                <TextInput id="serial" v-model="form.serial" type="text" class="mt-1 block w-full" required autofocus placeholder="e.g. SS-LEFT-0001" />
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
                                <TextInput id="firmware_version" v-model="form.firmware_version" type="text" class="mt-1 block w-full" placeholder="e.g. 1.0.0" />
                                <InputError class="mt-2" :message="form.errors.firmware_version" />
                            </div>

                            <div>
                                <InputLabel for="battery_pct" value="Battery Percentage (Optional)" />
                                <TextInput id="battery_pct" v-model="form.battery_pct" type="number" min="0" max="100" class="mt-1 block w-full" placeholder="0 - 100" />
                                <InputError class="mt-2" :message="form.errors.battery_pct" />
                            </div>

                            <div>
                                <InputLabel for="last_seen_at" value="Last Communication (Optional)" />
                                <TextInput id="last_seen_at" v-model="form.last_seen_at" type="datetime-local" class="mt-1 block w-full" />
                                <InputError class="mt-2" :message="form.errors.last_seen_at" />
                            </div>
                        </div>

                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            A device authentication token will be generated on save. It will be shown <span class="font-semibold">only once</span> - copy and store it securely.
                        </div>

                        <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-5">
                            <Link :href="route('devices.index')">
                                <SecondaryButton type="button">Cancel</SecondaryButton>
                            </Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Register Device
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
