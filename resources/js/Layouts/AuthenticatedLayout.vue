<script setup>
import { ref, watch, onMounted, computed } from 'vue';
import Sidebar from '@/Components/Sidebar.vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();

const isSidebarOpen = ref(true);
const mobileOpen = ref(false);

const getInitialTheme = () => {
    if (typeof window === 'undefined') return 'dark';
    return localStorage.getItem('smartstep_theme') === 'light' ? 'light' : 'dark';
};
const theme = ref(getInitialTheme());

if (typeof document !== 'undefined') {
    document.documentElement.classList.toggle('dark', theme.value === 'dark');
}

const userRole = computed(() => {
    const roles = page.props.auth.user?.roles ?? [];
    if (roles.includes('admin')) return 'ADMIN';
    if (roles.includes('doctor')) return 'DOCTOR';
    return 'CLINICIAN';
});

const userInitials = computed(() => {
    const name = page.props.auth.user?.name || 'User';
    return name.split(' ').map((n) => n[0]).join('').toUpperCase().slice(0, 2);
});

const toggleTheme = () => {
    theme.value = theme.value === 'dark' ? 'light' : 'dark';
};

watch(theme, (val) => {
    if (typeof window !== 'undefined') {
        localStorage.setItem('smartstep_theme', val);
    }
    if (typeof document !== 'undefined') {
        document.documentElement.classList.toggle('dark', val === 'dark');
    }
    window.dispatchEvent(new Event('smartstep-theme-changed'));
}, { immediate: true });
</script>

<template>
    <div
        :class="[
            'h-screen w-full flex transition-colors duration-300 relative overflow-hidden',
            theme === 'dark' ? 'bg-[#071A33] text-gray-100' : 'bg-[#E6F4FF] text-slate-900'
        ]"
    >
        <!-- Grid Texture -->
        <div
            class="fixed inset-0 pointer-events-none z-0"
            :style="{
                backgroundImage: theme === 'dark'
                    ? 'linear-gradient(to right, rgba(56,189,248,0.07) 1px, transparent 1px), linear-gradient(to bottom, rgba(56,189,248,0.07) 1px, transparent 1px)'
                    : 'linear-gradient(to right, rgba(2,132,199,0.06) 1px, transparent 1px), linear-gradient(to bottom, rgba(2,132,199,0.06) 1px, transparent 1px)',
                backgroundSize: '40px 40px'
            }"
        ></div>

        <Sidebar
            :theme="theme"
            :isOpen="isSidebarOpen"
            :mobileOpen="mobileOpen"
            class="relative z-20"
            @toggle-sidebar="isSidebarOpen = !isSidebarOpen"
            @close-mobile="mobileOpen = false"
        />

        <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden relative z-10">
            <!-- Header -->
            <header
                :class="[
                    'min-h-[5.5rem] shrink-0 border-b flex items-center justify-between px-4 sm:px-6 lg:px-8 z-30 backdrop-blur-xl transition-colors duration-300',
                    theme === 'dark'
                        ? 'bg-[#0A2540]/90 border-[#1B4F8A]'
                        : 'bg-[#0D47A1]/90 border-[#38BDF8] text-white'
                ]"
            >
                <div class="flex items-center gap-4 py-3">
                    <button
                        type="button"
                        @click.stop="mobileOpen = !mobileOpen"
                        class="lg:hidden p-2 rounded-xl border border-sky-400/30 text-sky-200 hover:text-white focus:outline-none"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div class="flex items-center gap-3.5">
                        <div
                            :class="[
                                'w-11 h-11 rounded-2xl flex items-center justify-center font-bold text-sm tracking-wider shrink-0 border shadow-lg',
                                theme === 'dark'
                                    ? 'bg-gradient-to-br from-[#0D47A1] to-[#1B9AF7] border-sky-400/40 text-white'
                                    : 'bg-white/15 border-white/40 text-white'
                            ]"
                        >
                            {{ userInitials }}
                        </div>

                        <div>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <span class="text-base sm:text-lg font-bold tracking-tight">
                                    Welcome back, {{ $page.props.auth.user.name }}
                                </span>

                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-[10px] font-bold tracking-widest uppercase rounded-full border"
                                    :class="userRole === 'ADMIN'
                                        ? theme === 'dark'
                                            ? 'bg-sky-400/15 text-sky-300 border-sky-400/40'
                                            : 'bg-white/20 text-white border-white/40'
                                        : theme === 'dark'
                                            ? 'bg-blue-500/15 text-blue-300 border-blue-500/30'
                                            : 'bg-white/15 text-sky-100 border-white/30'"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full bg-sky-300"></span>
                                    {{ userRole }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2 mt-0.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span :class="['text-[11px] font-medium tracking-wide', theme === 'dark' ? 'text-sky-200/70' : 'text-sky-100/90']">
                                    BioStep Smart Shoe Monitoring System
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Symbol-Only Theme Toggle + Admin/Profile Link (goes straight to Profile page) -->
                <div class="flex items-center gap-2.5">
                    <button
                        type="button"
                        @click.stop="toggleTheme"
                        :title="theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                        :class="[
                            'w-10 h-10 rounded-xl border flex items-center justify-center transition-all hover:scale-105',
                            theme === 'dark'
                                ? 'bg-[#0D3B66] border-[#1B4F8A] text-amber-300 hover:border-sky-400'
                                : 'bg-white/15 border-white/30 text-amber-300 hover:border-white'
                        ]"
                    >
                        <svg v-if="theme === 'dark'" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd" />
                        </svg>
                        <svg v-else class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" />
                        </svg>
                    </button>

                    <!-- Direct link to profile page -->
                    <Link
                        :href="route('profile.edit')"
                        title="Profile Settings"
                        :class="[
                            'w-10 h-10 rounded-xl border flex items-center justify-center transition-all hover:scale-105',
                            theme === 'dark'
                                ? 'bg-[#0D3B66] border-[#1B4F8A] text-sky-300 hover:border-sky-400'
                                : 'bg-white/15 border-white/30 text-white hover:border-white'
                        ]"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </Link>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto dashboard-scroll p-4 sm:p-6 lg:p-8 relative z-10">
                <slot />
            </main>
        </div>
    </div>
</template>

<style>
.dashboard-scroll::-webkit-scrollbar { width: 10px; height: 10px; }
.dashboard-scroll::-webkit-scrollbar-track { background: #E6F4FF; border-radius: 9999px; }
.dashboard-scroll::-webkit-scrollbar-thumb { background: linear-gradient(180deg, #1B9AF7, #0D47A1); border-radius: 9999px; border: 2px solid #E6F4FF; }
.dashboard-scroll::-webkit-scrollbar-thumb:hover { background: linear-gradient(180deg, #38BDF8, #1B9AF7); }

html.dark .dashboard-scroll::-webkit-scrollbar-track { background: #071A33; }
html.dark .dashboard-scroll::-webkit-scrollbar-thumb { background: linear-gradient(180deg, #1B9AF7, #0D3B66); border: 2px solid #071A33; }
html.dark .dashboard-scroll::-webkit-scrollbar-thumb:hover { background: linear-gradient(180deg, #38BDF8, #1B9AF7); }
</style>