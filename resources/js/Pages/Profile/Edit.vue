<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: { type: Boolean },
    status: { type: String },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? {});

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

const userInitials = computed(() => {
    const name = user.value?.name || 'User';
    return name.split(' ').map((n) => n[0]).join('').toUpperCase().slice(0, 2);
});

const userRole = computed(() => {
    const roles = user.value?.roles ?? [];
    if (roles.includes('admin')) return 'ADMIN';
    if (roles.includes('doctor')) return 'DOCTOR';
    return 'CLINICIAN';
});
</script>

<template>
    <Head title="Profile | Smart Step" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-5xl space-y-6 pb-10">
            <!-- Header Banner -->
            <div
                :class="[
                    'rounded-2xl border p-6 shadow-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4',
                    isDark
                        ? 'bg-gradient-to-r from-[#0A2540] via-[#0D47A1] to-[#1B9AF7] border-[#38BDF8]/40'
                        : 'bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8] border-white/50 text-white'
                ]"
            >
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-white/20 border border-white/40 flex items-center justify-center text-white font-extrabold text-lg shrink-0 backdrop-blur-md">
                        {{ userInitials }}
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Account Settings</p>
                        <h2 class="text-2xl font-bold tracking-tight text-white mt-0.5">
                            {{ user.name || 'Profile' }}
                        </h2>
                        <p class="mt-0.5 text-sm text-sky-100/90">{{ user.email }}</p>
                    </div>
                </div>

                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/20 border border-white/40 text-xs font-bold uppercase tracking-widest text-white w-fit">
                    <span class="w-1.5 h-1.5 rounded-full bg-sky-300"></span>
                    {{ userRole }}
                </span>
            </div>

            <!-- Update Profile Information -->
            <div
                :class="[
                    'rounded-2xl border p-6 sm:p-8 shadow-xl',
                    isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300'
                ]"
            >
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                    class="max-w-xl"
                />
            </div>

            <!-- Update Password -->
            <div
                :class="[
                    'rounded-2xl border p-6 sm:p-8 shadow-xl',
                    isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300'
                ]"
            >
                <UpdatePasswordForm class="max-w-xl" />
            </div>

            <!-- Delete User -->
            <div
                :class="[
                    'rounded-2xl border p-6 sm:p-8 shadow-xl',
                    isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300'
                ]"
            >
                <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>