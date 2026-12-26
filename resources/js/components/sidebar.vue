<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

import DashboardIcon from './sidebar-svgs/dashboard.vue';
import PosIcon from './sidebar-svgs/pos.vue';
import ProductsIcon from './sidebar-svgs/products.vue';
import HistoryIcon from './sidebar-svgs/history.vue';
import CreditIcon from './sidebar-svgs/credit.vue';
import ReportsIcon from './sidebar-svgs/reports.vue';
import CalendarIcon from './sidebar-svgs/calendar.vue';

defineProps({
    isOpen: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['close']);

const STORAGE_KEY = 'sidebar_collapsed';
const isCollapsed = ref(
    typeof window !== 'undefined' && window.localStorage.getItem(STORAGE_KEY) === 'true'
);

const toggleCollapse = () => {
    isCollapsed.value = !isCollapsed.value;
    if (typeof window !== 'undefined') {
        window.localStorage.setItem(STORAGE_KEY, String(isCollapsed.value));
    }
};

// --- Dynamic User & Store from Inertia Shared Props ---
const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? null);

// Swap to `authUser.value?.name` first if you prefer displaying "John Ivan Belaro" instead of "ivan.belaro"
const displayUsername = computed(
    () => authUser.value?.username || authUser.value?.name || 'Guest'
);

const storeName = computed(
    () => authUser.value?.store?.name || 'No store assigned'
);

const userRole = computed(() => authUser.value?.primary_role || '');

const profileTitle = computed(() => {
    const label = userRole.value
        ? `${displayUsername.value} (${userRole.value})`
        : displayUsername.value;
    return `${label} — ${storeName.value}`;
});

const userInitials = computed(() => {
    const source = (authUser.value?.name || authUser.value?.username || 'G').trim();
    const parts = source.split(/[\s._-]+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    }
    return source.slice(0, 2).toUpperCase();
});

const menuItems = [
    { name: 'Dashboard', path: '/dashboard', icon: DashboardIcon },
    { name: 'Point on Sales', path: '/pos', icon: PosIcon },
    {
        name: 'Products',
        path: '/products/list',
        activePrefixes: ['/products/list', '/products'],
        icon: ProductsIcon,
    },
    { name: 'Transaction History', path: '/transactions', icon: HistoryIcon },
    { name: 'Utang', path: '/credits', icon: CreditIcon },
    { name: 'Reports', path: '/reports', icon: ReportsIcon },
];

const isActive = (url, item) => {
    const cleanUrl = (url || '').split('?')[0];
    const prefixes = item.activePrefixes ?? [item.path];

    return prefixes.some(
        (prefix) => cleanUrl === prefix || cleanUrl.startsWith(`${prefix}/`)
    );
};

// --- Live Clock Logic ---
const currentDate = ref('');
const currentDay = ref('');
const currentTime = ref('');
let timer = null;

const updateTime = () => {
    const now = new Date();
    currentDate.value = now.toLocaleDateString('en-US', {
        month: 'long',
        day: 'numeric',
        year: 'numeric',
    });
    currentDay.value = now.toLocaleDateString('en-US', { weekday: 'long' });
    currentTime.value = now.toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
    });
};

onMounted(() => {
    updateTime();
    timer = setInterval(updateTime, 1000);
});

onUnmounted(() => {
    clearInterval(timer);
});
</script>

<template>
    <div class="shrink-0 lg:h-full">
        <!-- Mobile Overlay -->
        <div
            v-if="isOpen"
            class="fixed inset-0 bg-black/30 z-40 lg:hidden transition-opacity"
            @click="$emit('close')"
        ></div>

        <!-- Sidebar Container -->
        <div
            :class="[
                isOpen ? 'translate-x-0' : '-translate-x-full',
                isCollapsed ? 'lg:w-[78px]' : 'lg:w-[270px]',
            ]"
            class="fixed inset-y-0 left-0 z-50 w-[270px] max-w-[85vw] h-screen bg-white border-r border-r-gray-300 py-8 flex flex-col transition-all duration-300 ease-in-out lg:relative lg:translate-x-0 lg:h-full lg:max-w-none lg:rounded-l-xl"
        >
            <!-- Desktop Collapse Toggle (sits on the right border) -->
            <button
                type="button"
                :aria-label="isCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                :title="isCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                class="hidden lg:flex items-center justify-center absolute -right-3 top-9 z-20 w-6 h-6 rounded-full bg-white border border-gray-300 text-gray-500 shadow-sm hover:text-blue-600 hover:border-blue-300 transition cursor-pointer"
                @click="toggleCollapse"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="w-3.5 h-3.5 transition-transform duration-300"
                    :class="isCollapsed ? 'rotate-180' : ''"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="2.5"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <!-- Mobile Close Button -->
            <button
                type="button"
                class="absolute top-5 right-5 lg:hidden text-gray-500 hover:text-gray-800 transition-colors"
                @click="$emit('close')"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <!-- Logo -->
            <div
                class="mb-8 mt-2 lg:mt-0 px-4 flex items-center"
                :class="isCollapsed ? 'lg:justify-center lg:px-0' : ''"
            >
                <h1
                    class="font-bold text-3xl text-gray-800 whitespace-nowrap"
                    :class="isCollapsed ? 'lg:hidden' : ''"
                >
                    <span class="text-blue-600">Inve</span>ntory<span class="text-blue-600">++</span>
                </h1>
                <h1
                    class="hidden font-bold text-xl text-gray-800 whitespace-nowrap"
                    :class="isCollapsed ? 'lg:block' : 'lg:hidden'"
                >
                    I<span class="text-blue-600">++</span>
                </h1>
            </div>

            <div class="flex-1 overflow-y-auto overflow-x-hidden">
                <!-- User Profile Card -->
                <div class="px-3">
                    <div
                        :title="profileTitle"
                        class="bg-gray-100 rounded-xl p-3 flex items-center justify-between mb-8 cursor-pointer hover:bg-gray-200 transition-colors"
                        :class="isCollapsed ? 'lg:justify-center lg:p-2.5' : ''"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-full bg-blue-200 text-blue-700 text-xs font-bold flex items-center justify-center shrink-0">
                                {{ userInitials }}
                            </div>
                            <div
                                class="flex flex-col min-w-0"
                                :class="isCollapsed ? 'lg:hidden' : ''"
                            >
                                <h2 class="text-sm font-bold text-gray-800 whitespace-nowrap truncate">
                                    {{ displayUsername }}
                                </h2>
                                <p class="text-xs text-gray-500 font-medium whitespace-nowrap truncate">
                                    {{ storeName }}
                                </p>
                            </div>
                        </div>
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-4 w-4 text-gray-500 shrink-0"
                            :class="isCollapsed ? 'lg:hidden' : ''"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                        >
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </div>
                </div>

                <!-- Navigation Header -->
                <p
                    class="text-[11px] text-gray-400 font-bold mb-4 tracking-wider uppercase px-4 whitespace-nowrap"
                    :class="isCollapsed ? 'lg:hidden' : ''"
                >
                    INVENTORY++ MENU
                </p>
                <div
                    class="hidden border-t border-gray-200 mx-4 mb-3"
                    :class="isCollapsed ? 'lg:block' : 'lg:hidden'"
                ></div>

                <!-- Navigation -->
                <nav class="flex flex-col gap-1 px-2">
                    <Link
                        v-for="item in menuItems"
                        :key="item.name"
                        :href="item.path"
                        :title="isCollapsed ? item.name : undefined"
                        :class="[
                            isActive(page.url, item)
                                ? 'bg-blue-100 text-blue-700 font-semibold border-blue-200'
                                : 'border-transparent text-gray-500 hover:bg-gray-50 hover:text-gray-700 font-medium',
                            isCollapsed ? 'lg:justify-center lg:px-0' : '',
                            'flex items-center gap-3 px-3 py-2.5 rounded-lg border transition-all duration-200',
                        ]"
                        @click="$emit('close')"
                    >
                        <component
                            :is="item.icon"
                            class="shrink-0 opacity-80"
                            :class="isCollapsed ? '!w-4 !h-4 lg:!w-5 lg:!h-5' : '!w-4 !h-4'"
                        />
                        <span
                            class="text-xs whitespace-nowrap"
                            :class="isCollapsed ? 'lg:hidden' : ''"
                        >
                            {{ item.name }}
                        </span>
                    </Link>
                </nav>
            </div>

            <!-- Sticky Responsive Date/Day/Time Widget -->
            <div class="px-3 mt-4 shrink-0">
                <div
                    :title="isCollapsed ? `${currentDay}, ${currentDate} • ${currentTime}` : undefined"
                    class="bg-gray-100 rounded-xl p-2.5 sm:p-3 flex items-center gap-2.5 sm:gap-3 border border-gray-200 shadow-sm min-w-0"
                    :class="isCollapsed ? 'lg:justify-center lg:p-2.5' : ''"
                >
                    <CalendarIcon
                        class="text-slate-500 shrink-0 transition-all duration-200"
                        :class="isCollapsed ? '!w-8 !h-8 sm:!w-9 sm:!h-9 lg:!w-6 lg:!h-6' : '!w-8 !h-8 sm:!w-9 sm:!h-9'"
                    />
                    <div
                        class="flex flex-col min-w-0 flex-1"
                        :class="isCollapsed ? 'lg:hidden' : ''"
                    >
                        <h2 class="text-[12px] sm:text-[13px] font-bold text-slate-600 leading-tight truncate">
                            {{ currentDate }}
                        </h2>
                        <div class="flex flex-wrap items-baseline justify-between gap-x-2 text-[11px] sm:text-[12px] text-slate-500 font-medium leading-tight mt-0.5">
                            <span class="truncate">{{ currentDay }}</span>
                            <span class="tabular-nums shrink-0">{{ currentTime }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
