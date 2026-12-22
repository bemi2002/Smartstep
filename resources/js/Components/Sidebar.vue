<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    theme: { type: String, default: 'dark' },
    isOpen: { type: Boolean, default: true },
});

const emit = defineEmits(['toggle-sidebar', 'close-mobile']);

const page = usePage();
const permissions = computed(() => page.props.auth.user?.permissions ?? []);
const can = (permission) => permissions.value.includes(permission);

const navItems = computed(() => {
    const items = [
        { name: 'Dashboard', activePattern: 'dashboard', href: route('dashboard'), icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6' },
        { name: 'Customers', activePattern: 'patients.*', href: route('patients.index'), show: can('view patients'), icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z' },
        { name: 'Devices', activePattern: 'devices.*', href: route('devices.index'), show: can('view devices') && page.props.auth.user?.roles?.includes('admin'), icon: 'M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z' },
        { name: 'Gait Sessions', activePattern: 'gait-sessions.*', href: route('gait-sessions.index'), icon: 'M13 10V3L4 14h7v7l9-11h-7z' },
        { name: 'GPS Tracker', activePattern: 'gps-tracker.*', href: route('gps-tracker.index'), icon: 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z M15 11a3 3 0 11-6 0 3 3 0 016 0z' },
        { name: 'Live Monitoring', activePattern: 'live-monitoring.*', href: route('live-monitoring.index'), icon: 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z' },
        { name: 'Historical Data', activePattern: 'historical-data.*', href: route('historical-data.index'), icon: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z' },
        { name: 'Alerts', activePattern: 'alerts.*', href: route('alerts.index'), icon: 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9' },
        { name: 'SMS Notifications', activePattern: 'sms-notifications.*', href: route('sms-notifications.index'), show: page.props.auth.user?.roles?.includes('admin') || page.props.auth.user?.roles?.includes('doctor'), icon: 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z' },
        {
            name: 'Settings',
            activePattern: 'settings.*',
            href: route('settings.users.index'),
            show: page.props.auth.user?.roles?.includes('admin'),
            icon: 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
        },
    ];
    return items.filter(item => item.show === undefined || item.show);
});
</script>

<template>
    <div
        v-if="$attrs.mobileOpen"
        @click.stop="emit('close-mobile')"
        class="fixed inset-0 bg-black/70 z-40 lg:hidden backdrop-blur-sm"
    ></div>

    <aside
        :class="[
            'flex flex-col shrink-0 transition-all duration-300 border-r relative overflow-hidden fixed lg:sticky top-0 h-screen z-40',
            theme === 'dark'
                ? 'bg-gradient-to-b from-[#0A2540] via-[#0D3B66] to-[#071A33] border-[#1B4F8A] text-slate-200'
                : 'bg-gradient-to-b from-[#0D47A1] via-[#1B9AF7] to-[#0D47A1] border-[#38BDF8] text-white',
            isOpen ? 'w-64' : 'w-20',
            $attrs.mobileOpen ? 'flex' : 'hidden lg:flex'
        ]"
    >
        <div
            class="absolute inset-0 pointer-events-none opacity-[0.08]"
            style="background-image: linear-gradient(to right, #60A5FA 1px, transparent 1px), linear-gradient(to bottom, #60A5FA 1px, transparent 1px); background-size: 28px 28px;"
        ></div>
        <div class="absolute -top-16 -left-16 w-48 h-48 bg-sky-400/20 rounded-full blur-3xl pointer-events-none"></div>

        <!-- TOP: Big Smartshoe1.png Only -->
        <div
            :class="[
                'border-b relative z-10 flex flex-col items-center justify-center transition-all duration-300 shrink-0',
                theme === 'dark' ? 'border-[#1B4F8A]/70' : 'border-white/25',
                isOpen ? 'py-5 px-4' : 'py-4 px-2'
            ]"
        >
            <button
                type="button"
                @click.stop="emit('toggle-sidebar')"
                class="hidden lg:flex absolute top-3 right-3 p-1.5 rounded-lg text-sky-200 hover:text-white hover:bg-white/10 transition"
                title="Collapse Sidebar"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path :d="isOpen ? 'M15 19l-7-7 7-7' : 'M9 5l7 7-7 7'" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>

            <Link :href="route('dashboard')" class="flex items-center justify-center">
                <img
                    src="/Smartshoe1.png"
                    alt="Smart Step"
                    :class="[
                        'object-contain drop-shadow-[0_0_20px_rgba(56,189,248,0.65)] transition-all duration-300',
                        isOpen ? 'h-24 w-auto max-w-[170px]' : 'h-12 w-12'
                    ]"
                />
            </Link>
        </div>

        <!-- NAVIGATION LINKS -->
        <nav class="flex-1 overflow-y-auto sidebar-scroll px-2.5 py-4 space-y-1.5 relative z-10">
            <p v-if="isOpen" class="px-3 text-[10px] font-semibold uppercase tracking-widest text-sky-200/70 mb-2">
                Clinical Navigation
            </p>

            <Link
                v-for="item in navItems"
                :key="item.name"
                :href="item.href"
                :title="!isOpen ? item.name : ''"
                :class="[
                    'group relative flex items-center rounded-xl text-sm font-medium transition-all duration-200 border',
                    isOpen ? 'justify-start px-3 py-2.5' : 'justify-center px-0 py-3',
                    route().current(item.activePattern)
                        ? theme === 'dark'
                            ? 'bg-[#0D47A1] text-white border-[#1B9AF7]/60 shadow-lg shadow-blue-950/50'
                            : 'bg-white/20 text-white border-white/40 shadow-lg'
                        : theme === 'dark'
                            ? 'text-slate-300 border-transparent hover:bg-[#0D47A1]/50 hover:text-white'
                            : 'text-sky-100 border-transparent hover:bg-white/10 hover:text-white'
                ]"
            >
                <span v-if="route().current(item.activePattern)" class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sky-300 shadow-[0_0_10px_#38BDF8]"></span>

                <div class="flex items-center gap-3">
                    <svg
                        :class="['w-5 h-5 shrink-0 transition-transform group-hover:scale-110', route().current(item.activePattern) ? 'text-sky-300' : 'text-sky-200/70 group-hover:text-white']"
                        fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" />
                    </svg>
                    <span v-if="isOpen" class="whitespace-nowrap">{{ item.name }}</span>
                </div>
            </Link>
        </nav>

        <!-- Bottom Area: Clickable User Profile + Logout -->
        <div
            :class="[
                'p-3 m-2.5 rounded-2xl border backdrop-blur-md relative z-10 shrink-0 space-y-2.5',
                theme === 'dark' ? 'bg-[#0D3B66]/80 border-[#1B4F8A]' : 'bg-black/20 border-white/25'
            ]"
        >
            <!-- Clickable User Info -> Profile Page -->
            <Link
                :href="route('profile.edit')"
                :title="!isOpen ? 'Profile Settings' : ''"
                :class="[
                    'flex items-center rounded-xl transition hover:bg-white/10 p-1.5 -m-1.5',
                    isOpen ? 'gap-3' : 'justify-center'
                ]"
            >
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-400 to-blue-600 flex items-center justify-center text-white font-bold text-xs shrink-0 shadow-md">
                    {{ $page.props.auth.user.name?.charAt(0)?.toUpperCase() || 'U' }}
                </div>
                <div v-if="isOpen" class="overflow-hidden">
                    <p class="text-xs font-semibold text-white truncate hover:underline">
                        {{ $page.props.auth.user.name }}
                    </p>
                    <p class="text-[10px] text-sky-100/80 truncate">
                        {{ $page.props.auth.user.email }}
                    </p>
                </div>
            </Link>

            <!-- Logout Button -->
            <Link
                :href="route('logout')"
                method="post"
                as="button"
                :title="!isOpen ? 'Log Out' : ''"
                :class="[
                    'w-full flex items-center rounded-xl border border-red-400/40 bg-red-500/15 text-red-300 hover:bg-red-500/25 transition',
                    isOpen ? 'justify-center gap-2 px-3 py-2 text-xs font-bold uppercase tracking-wider' : 'justify-center px-0 py-2.5'
                ]"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span v-if="isOpen">Log Out</span>
            </Link>
        </div>
    </aside>
</template>

<style scoped>
.sidebar-scroll::-webkit-scrollbar { width: 6px; }
.sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
.sidebar-scroll::-webkit-scrollbar-thumb { background-color: rgba(56, 189, 248, 0.45); border-radius: 9999px; }
.sidebar-scroll::-webkit-scrollbar-thumb:hover { background-color: rgba(56, 189, 248, 0.85); }
</style>