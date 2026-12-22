<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, nextTick } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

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

const form = useForm({ password: '' });

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;
    nextTick(() => passwordInput.value?.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;
    form.reset();
};
</script>

<template>
    <section>
        <header>
            <h2 :class="['text-lg font-bold', isDark ? 'text-red-300' : 'text-red-700']">
                Delete Account
            </h2>
            <p class="mt-1 text-sm" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">
                Once your account is deleted, all of its resources and data will be permanently deleted.
            </p>
        </header>

        <button
            type="button"
            @click="confirmUserDeletion"
            class="mt-5 inline-flex items-center rounded-xl border border-red-400/40 bg-red-500/20 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-red-300 hover:bg-red-500/30 transition"
        >
            Delete Account
        </button>

        <!-- Modal -->
        <div
            v-if="confirmingUserDeletion"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4"
            @click.self="closeModal"
        >
            <div :class="['w-full max-w-md rounded-2xl border p-6 shadow-2xl', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">
                    Are you sure you want to delete your account?
                </h3>
                <p class="mt-2 text-sm" :class="isDark ? 'text-sky-200/75' : 'text-slate-600'">
                    Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm.
                </p>

                <div class="mt-4">
                    <label for="delete_password" :class="['block text-xs font-bold uppercase tracking-wider mb-2', isDark ? 'text-sky-200' : 'text-[#0D47A1]']">
                        Password
                    </label>
                    <input
                        id="delete_password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        placeholder="Enter your password"
                        :class="[
                            'w-full rounded-xl px-4 py-2.5 text-sm outline-none transition border',
                            isDark
                                ? 'bg-[#0A2540] border-[#1B4F8A] text-white focus:border-sky-400'
                                : 'bg-sky-50 border-sky-300 text-slate-900 focus:border-[#1B9AF7]'
                        ]"
                    />
                    <p v-if="form.errors.password" class="mt-1.5 text-xs text-red-400">{{ form.errors.password }}</p>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        @click="closeModal"
                        :class="[
                            'px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider border transition',
                            isDark
                                ? 'bg-[#0A2540] text-sky-200 border-[#1B4F8A] hover:border-sky-400'
                                : 'bg-slate-100 text-slate-700 border-slate-300 hover:bg-slate-200'
                        ]"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="deleteUser"
                        :disabled="form.processing"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider text-white bg-red-600 hover:bg-red-500 disabled:opacity-50 transition"
                    >
                        {{ form.processing ? 'Deleting...' : 'Delete Account' }}
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>