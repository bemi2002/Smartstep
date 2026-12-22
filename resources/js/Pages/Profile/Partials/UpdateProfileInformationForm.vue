<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    mustVerifyEmail: { type: Boolean },
    status: { type: String },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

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

const form = useForm({
    name: user.value.name,
    email: user.value.email,
});

const submit = () => {
    form.patch(route('profile.update'));
};
</script>

<template>
    <section>
        <header>
            <h2 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">
                Profile Information
            </h2>
            <p class="mt-1 text-sm" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">
                Update your account's profile information and email address.
            </p>
        </header>

        <form @submit.prevent="submit" class="mt-6 space-y-5">
            <!-- Name -->
            <div>
                <label for="name" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                    Name
                </label>
                <input
                    id="name"
                    v-model="form.name"
                    type="text"
                    required
                    autofocus
                    autocomplete="name"
                    :class="[
                        'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                        isDark
                            ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                            : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                    ]"
                />
                <p v-if="form.errors.name" class="mt-1.5 text-xs text-red-400">{{ form.errors.name }}</p>
            </div>

            <!-- Email -->
            <div>
                <label for="email" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                    Email
                </label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    autocomplete="username"
                    :class="[
                        'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                        isDark
                            ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                            : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                    ]"
                />
                <p v-if="form.errors.email" class="mt-1.5 text-xs text-red-400">{{ form.errors.email }}</p>
            </div>

            <!-- Verification -->
            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm" :class="isDark ? 'text-sky-200/80' : 'text-slate-600'">
                    Your email address is unverified.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="underline text-sky-400 hover:text-sky-300 font-semibold"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>
                <div
                    v-if="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-semibold text-emerald-400"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <!-- Save -->
            <div class="flex items-center gap-4 pt-1">
                <button
                    type="submit"
                    :disabled="form.processing"
                    :class="[
                        'inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider text-white shadow-lg transition hover:brightness-110',
                        form.processing ? 'opacity-50 cursor-not-allowed' : '',
                        'bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8]'
                    ]"
                >
                    {{ form.processing ? 'Saving...' : 'Save' }}
                </button>
                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p v-if="form.recentlySuccessful" class="text-sm font-semibold text-emerald-400">Saved.</p>
                </Transition>
            </div>
        </form>
    </section>
</template>