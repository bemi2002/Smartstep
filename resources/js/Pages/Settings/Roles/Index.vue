<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    roles: { type: Array, default: () => [] },
    permissions: { type: Array, default: () => [] },
});

const getInitialTheme = () => {
    if (typeof window === 'undefined') return 'dark';
    return localStorage.getItem('smartstep_theme') === 'light' ? 'light' : 'dark';
};
const theme = ref(getInitialTheme());
const syncTheme = () => { theme.value = getInitialTheme(); };

const getInitialAccordion = (key) => {
    if (typeof window === 'undefined') return true;
    const saved = localStorage.getItem(key);
    return saved === null ? true : saved === '1';
};

const openRoles = ref(getInitialAccordion('settings_open_roles'));
watch(openRoles, (val) => {
    if (typeof window !== 'undefined') localStorage.setItem('settings_open_roles', val ? '1' : '0');
});

onMounted(() => {
    syncTheme();
    window.addEventListener('smartstep-theme-changed', syncTheme);
});
onUnmounted(() => {
    window.removeEventListener('smartstep-theme-changed', syncTheme);
});
const isDark = computed(() => theme.value === 'dark');

const safeRoles = computed(() => {
    const raw = Array.isArray(props.roles) ? props.roles : [];
    return raw.map(r => {
        if (typeof r === 'string') {
            return { id: r, name: r, permissions: [] };
        }
        return {
            id: r.id ?? r.name,
            name: r.name ?? String(r),
            permissions: Array.isArray(r.permissions) ? r.permissions : [],
        };
    });
});

const safePermissions = computed(() => Array.isArray(props.permissions) ? props.permissions : []);

const showModal = ref(false);
const editingRole = ref(null);
const viewingRole = ref(null);

const form = useForm({
    name: '',
    permissions: [],
});

const openCreate = () => {
    editingRole.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEdit = (role) => {
    editingRole.value = role;
    form.name = role.name;
    form.permissions = Array.isArray(role.permissions) ? [...role.permissions] : [];
    form.clearErrors();
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    editingRole.value = null;
    form.reset();
};

const openView = (role) => { viewingRole.value = role; };
const closeView = () => { viewingRole.value = null; };

const submit = () => {
    if (editingRole.value) {
        form.patch(route('settings.roles.update', editingRole.value.id), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('settings.roles.store'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};

const deleteRole = (role) => {
    if (confirm(`Delete role "${role.name}"?`)) {
        router.delete(route('settings.roles.destroy', role.id), { preserveScroll: true });
    }
};

const togglePermission = (perm) => {
    if (form.permissions.includes(perm)) {
        form.permissions = form.permissions.filter(p => p !== perm);
    } else {
        form.permissions = [...form.permissions, perm];
    }
};
</script>

<template>
    <Head title="Settings — Roles" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-6xl space-y-6 pb-10">
            <div
                :class="[
                    'rounded-2xl border p-6 shadow-xl',
                    isDark
                        ? 'bg-gradient-to-r from-[#0A2540] via-[#0D47A1] to-[#1B9AF7] border-[#38BDF8]/40'
                        : 'bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8] border-white/50 text-white'
                ]"
            >
                <p class="text-xs font-bold uppercase tracking-widest text-sky-200">Administration</p>
                <h2 class="text-2xl font-bold tracking-tight text-white mt-1">Settings — Roles</h2>
                <p class="mt-1 text-sm text-sky-100/90">Create roles and configure their permissions.</p>
            </div>

            <div v-if="$page.props.flash?.success" class="rounded-xl border border-emerald-400/40 bg-emerald-500/15 px-4 py-3 text-sm text-emerald-300">
                {{ $page.props.flash.success }}
            </div>
            <div v-if="$page.props.flash?.error" class="rounded-xl border border-red-400/40 bg-red-500/15 px-4 py-3 text-sm text-red-300">
                {{ $page.props.flash.error }}
            </div>

            <div class="rounded-2xl overflow-hidden shadow-xl border" :class="isDark ? 'border-[#1B4F8A]' : 'border-sky-300'">
                <button
                    type="button"
                    @click="openRoles = !openRoles"
                    :class="[
                        'w-full flex items-center justify-between gap-4 px-6 py-5 text-left transition',
                        isDark
                            ? 'bg-gradient-to-r from-[#0A2540] via-[#0D47A1] to-[#1B9AF7] hover:brightness-110'
                            : 'bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8] hover:brightness-110'
                    ]"
                >
                    <div class="flex items-center gap-4">
                        <div class="w-11 h-11 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center text-white shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-white">Roles</h3>
                            <p class="text-xs text-sky-100/80">Configure roles and permissions</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="rounded-lg bg-white/15 border border-white/25 px-3 py-1 text-xs font-bold text-white">
                            {{ safeRoles.length }} Roles
                        </span>
                        <svg :class="['w-5 h-5 text-white transition-transform duration-200', openRoles ? 'rotate-180' : '']"
                             fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </button>

                <div v-show="openRoles" :class="['border-t p-6 space-y-4', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-200']">
                    <div class="flex justify-end">
                        <button
                            @click="openCreate"
                            class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8] px-4 py-2 text-xs font-bold uppercase tracking-wider text-white shadow-lg hover:brightness-110 transition"
                        >
                            + New Role
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead :class="isDark ? 'bg-[#0A2540] text-sky-300' : 'bg-sky-50 text-[#0D47A1]'">
                                <tr>
                                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Role</th>
                                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">Permissions</th>
                                    <th class="px-4 py-3 text-right text-[11px] font-bold uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y" :class="isDark ? 'divide-[#1B4F8A]/60' : 'divide-sky-100'">
                                <tr v-for="role in safeRoles" :key="role.id || role.name">
                                    <td class="px-4 py-3 font-bold capitalize" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ role.name }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1.5 max-w-xl">
                                            <span
                                                v-for="perm in (role.permissions || [])"
                                                :key="perm"
                                                class="rounded-md px-2 py-0.5 text-[10px] font-semibold border"
                                                :class="isDark
                                                    ? 'bg-[#132347] text-white border-[#38BDF8]/60'
                                                    : 'bg-sky-100 text-[#0D47A1] border-sky-300'"
                                            >
                                                {{ perm }}
                                            </span>
                                            <span v-if="!(role.permissions || []).length" class="text-xs italic opacity-60">No permissions</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex justify-end gap-2">
                                            <button
                                                @click="openView(role)"
                                                title="View Role"
                                                :class="[
                                                    'inline-flex h-8 w-8 items-center justify-center rounded-lg border transition',
                                                    isDark
                                                        ? 'border-[#1B4F8A] bg-[#0A2540] text-sky-300 hover:border-sky-400'
                                                        : 'border-sky-300 bg-sky-50 text-[#0D47A1] hover:bg-sky-100'
                                                ]"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </button>
                                            <button
                                                @click="openEdit(role)"
                                                title="Edit Role"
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
                                            <button
                                                @click="deleteRole(role)"
                                                title="Delete Role"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-400/40 bg-red-500/20 text-red-300 hover:bg-red-500/30 transition"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- View Role Modal -->
            <div v-if="viewingRole" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4" @click.self="closeView">
                <div :class="['w-full max-w-xl rounded-2xl border p-6 shadow-2xl max-h-[90vh] overflow-y-auto', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <div class="flex items-center justify-between">
                        <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">Role Details</h3>
                        <button @click="closeView" class="text-sm font-bold text-sky-400 hover:underline">Close</button>
                    </div>
                    <div class="mt-4 space-y-3 text-sm">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">Role Name</p>
                            <p class="font-bold capitalize" :class="isDark ? 'text-sky-300' : 'text-[#0D47A1]'">{{ viewingRole.name }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">Permissions</p>
                            <div class="flex flex-wrap gap-1.5 mt-1">
                                <span v-for="p in (viewingRole.permissions || [])" :key="p" class="rounded-md px-2 py-0.5 text-[11px] font-semibold border"
                                      :class="isDark ? 'bg-[#132347] text-white border-[#38BDF8]/60' : 'bg-sky-100 text-[#0D47A1] border-sky-300'">{{ p }}</span>
                                <span v-if="!(viewingRole.permissions || []).length" class="text-xs italic opacity-60">No permissions</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Create / Edit Role Modal -->
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4" @click.self="closeModal">
                <div :class="['w-full max-w-xl rounded-2xl border p-6 shadow-2xl max-h-[90vh] overflow-y-auto', isDark ? 'bg-[#0D3B66] border-[#1B4F8A]' : 'bg-white border-sky-300']">
                    <h3 :class="['text-lg font-bold', isDark ? 'text-white' : 'text-[#0D47A1]']">
                        {{ editingRole ? 'Edit Role' : 'Create Role' }}
                    </h3>
                    <form @submit.prevent="submit" class="mt-4 space-y-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Role Name *</label>
                            <input v-model="form.name" type="text" required :class="['w-full rounded-xl px-4 py-2.5 text-sm border outline-none', isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-white' : 'bg-sky-50 border-sky-300 text-slate-900']" />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-red-400">{{ form.errors.name }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider mb-2" :class="isDark ? 'text-sky-200' : 'text-[#0D47A1]'">Permissions</label>
                            <div class="grid grid-cols-2 gap-2 max-h-64 overflow-y-auto p-1">
                                <button
                                    type="button"
                                    v-for="perm in safePermissions"
                                    :key="perm"
                                    @click="togglePermission(perm)"
                                    :class="[
                                        'px-3 py-2 rounded-lg text-[11px] font-bold border text-left transition',
                                        form.permissions.includes(perm)
                                            ? 'bg-gradient-to-r from-[#0D47A1] to-[#1B9AF7] text-white border-transparent shadow'
                                            : isDark ? 'bg-[#0A2540] border-[#1B4F8A] text-sky-100 hover:border-sky-400' : 'bg-sky-50 border-sky-300 text-[#0D47A1] hover:bg-sky-100'
                                    ]"
                                >
                                    {{ perm }}
                                </button>
                            </div>
                        </div>
                        <div class="flex justify-end gap-3 pt-4">
                            <button type="button" @click="closeModal" :class="['px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider border', isDark ? 'bg-[#0A2540] text-sky-200 border-[#1B4F8A]' : 'bg-slate-100 text-slate-700 border-slate-300']">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider text-white shadow-lg transition hover:brightness-110 bg-gradient-to-r from-[#0D47A1] via-[#1B9AF7] to-[#38BDF8]">
                                {{ form.processing ? 'Saving...' : (editingRole ? 'Update Role' : 'Create Role') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>