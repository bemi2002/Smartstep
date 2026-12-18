
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    patients: {
        type: Array,
        default: () => [],
    },
    devices: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    patient_id: '',
    left_device_id: '',
    right_device_id: '',
    type: 'Walking Assessment',
    notes: '',
});

const submit = () => {
    form.post(route('gait-sessions.store'));
};
</script>

<template>
    <Head title="Start Gait Session" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-green-50 py-8">
            <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">

                <div class="mb-8">
                    <Link
                        :href="route('gait-sessions.index')"
                        class="text-sm font-semibold text-green-700 hover:text-green-900"
                    >
                        ← Back to Gait Sessions
                    </Link>

                    <h1 class="mt-4 text-3xl font-bold text-green-900">
                        Start New Gait Session
                    </h1>

                    <p class="mt-2 text-sm text-gray-600">
                        Select a patient and assign the smart shoe devices for monitoring.
                    </p>
                </div>

                <form
                    @submit.prevent="submit"
                    class="space-y-6 rounded-xl bg-white p-6 shadow-sm sm:p-8"
                >
                    <div>
                        <h2 class="text-lg font-semibold text-green-900">
                            Patient Information
                        </h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Choose the patient participating in this session.
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Select Patient <span class="text-red-500">*</span>
                        </label>

                        <select
                            v-model="form.patient_id"
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-green-600 focus:ring-green-600"
                            required
                        >
                            <option value="" disabled>Select a patient</option>
                            <option
                                v-for="patient in patients"
                                :key="patient.id"
                                :value="patient.id"
                            >
                                {{ patient.name }} ({{ patient.code }})
                            </option>
                        </select>

                        <p v-if="form.errors.patient_id" class="mt-1 text-sm text-red-600">
                            {{ form.errors.patient_id }}
                        </p>

                        <p v-if="!patients.length" class="mt-2 text-sm text-amber-600">
                            No patients available. Add a patient before starting a session.
                        </p>
                    </div>

                    <div class="border-t border-gray-100 pt-6">
                        <h2 class="text-lg font-semibold text-green-900">
                            Smart Shoe Device Assignment
                        </h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Assign the left and right shoe devices. Device assignment is optional for now.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Left Shoe Device
                            </label>

                            <select
                                v-model="form.left_device_id"
                                class="w-full rounded-lg border-gray-300 shadow-sm focus:border-green-600 focus:ring-green-600"
                            >
                                <option value="">No device assigned</option>
                                <option
                                    v-for="device in devices.filter(device => device.side === 'L')"
                                    :key="device.id"
                                    :value="device.id"
                                >
                                    {{ device.serial }}
                                </option>
                            </select>

                            <p v-if="form.errors.left_device_id" class="mt-1 text-sm text-red-600">
                                {{ form.errors.left_device_id }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Right Shoe Device
                            </label>

                            <select
                                v-model="form.right_device_id"
                                class="w-full rounded-lg border-gray-300 shadow-sm focus:border-green-600 focus:ring-green-600"
                            >
                                <option value="">No device assigned</option>
                                <option
                                    v-for="device in devices.filter(device => device.side === 'R')"
                                    :key="device.id"
                                    :value="device.id"
                                >
                                    {{ device.serial }}
                                </option>
                            </select>

                            <p v-if="form.errors.right_device_id" class="mt-1 text-sm text-red-600">
                                {{ form.errors.right_device_id }}
                            </p>
                        </div>
                    </div>

                    <div class="border-t border-gray-100 pt-6">
                        <h2 class="text-lg font-semibold text-green-900">
                            Session Details
                        </h2>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Session Type
                        </label>

                        <select
                            v-model="form.type"
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-green-600 focus:ring-green-600"
                        >
                            <option value="Walking Assessment">Walking Assessment</option>
                            <option value="Balance Assessment">Balance Assessment</option>
                            <option value="Rehabilitation">Rehabilitation</option>
                            <option value="Free Walking">Free Walking</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Notes
                        </label>

                        <textarea
                            v-model="form.notes"
                            rows="4"
                            placeholder="Enter observations or session notes..."
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-green-600 focus:ring-green-600"
                        ></textarea>

                        <p v-if="form.errors.notes" class="mt-1 text-sm text-red-600">
                            {{ form.errors.notes }}
                        </p>
                    </div>

                    <div class="flex flex-col-reverse justify-end gap-3 border-t border-gray-100 pt-6 sm:flex-row">
                        <Link
                            :href="route('gait-sessions.index')"
                            class="rounded-lg border border-gray-300 px-5 py-3 text-center text-sm font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            Cancel
                        </Link>

                        <button
                            type="submit"
                            :disabled="form.processing || !patients.length"
                            class="rounded-lg bg-green-700 px-6 py-3 text-sm font-semibold text-white shadow hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ form.processing ? 'Starting Session...' : 'Start Gait Session' }}
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
