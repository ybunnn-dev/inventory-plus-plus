<script setup>
import { computed } from 'vue';

const props = defineProps({
    currentPage: {
        type: Number,
        required: true,
    },
    lastPage: {
        type: Number,
        required: true,
    },
    from: {
        type: Number,
        default: 0,
    },
    to: {
        type: Number,
        default: 0,
    },
    total: {
        type: Number,
        default: 0,
    },
    perPage: {
        type: Number,
        default: 10,
    },
    perPageOptions: {
        type: Array,
        default: () => [10, 20, 50],
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['change-page', 'change-per-page']);

const visiblePages = computed(() => {
    const total = Math.max(1, props.lastPage);
    const current = Math.min(Math.max(1, props.currentPage), total);

    if (total <= 7) {
        return Array.from({ length: total }, (_, i) => i + 1);
    }

    const pages = [1];
    let start = Math.max(2, current - 1);
    let end = Math.min(total - 1, current + 1);

    if (current <= 3) {
        start = 2;
        end = 4;
    } else if (current >= total - 2) {
        start = total - 3;
        end = total - 1;
    }

    if (start > 2) pages.push('...');
    for (let p = start; p <= end; p++) {
        pages.push(p);
    }
    if (end < total - 1) pages.push('...');
    pages.push(total);

    return pages;
});
</script>

<template>
    <div class="border-t border-gray-200 px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white">
        <!-- Range summary + per-page selector -->
        <div class="flex flex-wrap items-center gap-3 text-xs text-gray-500">
            <span v-if="total > 0">
                Showing
                <span class="font-semibold text-gray-800">{{ from }}</span>–<span class="font-semibold text-gray-800">{{ to }}</span>
                of
                <span class="font-semibold text-gray-800">{{ total }}</span>
                {{ total === 1 ? 'product' : 'products' }}
            </span>
            <span v-else>0 products</span>

            <label class="inline-flex items-center gap-1.5">
                <span>Rows:</span>
                <select
                    :value="perPage"
                    :disabled="disabled"
                    class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs font-medium text-gray-700 focus:border-blue-500 focus:outline-none disabled:opacity-50"
                    @change="emit('change-per-page', Number($event.target.value))"
                >
                    <option v-for="opt in perPageOptions" :key="opt" :value="opt">
                        {{ opt }}
                    </option>
                </select>
            </label>
        </div>

        <!-- Page controls -->
        <nav aria-label="Pagination" class="flex items-center gap-1">
            <button
                type="button"
                :disabled="disabled || currentPage <= 1"
                class="inline-flex items-center gap-1 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                @click="emit('change-page', currentPage - 1)"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Prev
            </button>

            <!-- Compact indicator on very narrow screens -->
            <span class="sm:hidden px-2.5 text-xs font-medium text-gray-600">
                Page {{ currentPage }} / {{ lastPage }}
            </span>

            <!-- Numbered buttons on sm+ -->
            <div class="hidden sm:flex items-center gap-1">
                <template
                    v-for="(page, idx) in visiblePages"
                    :key="page === '...' ? `dots-${idx}` : `page-${page}`"
                >
                    <span
                        v-if="page === '...'"
                        class="px-2 py-1 text-xs text-gray-400 select-none"
                    >
                        ...
                    </span>
                    <button
                        v-else
                        type="button"
                        :disabled="disabled"
                        class="min-w-[2rem] h-8 rounded-lg px-2 text-xs font-semibold transition cursor-pointer disabled:cursor-not-allowed"
                        :class="
                            page === currentPage
                                ? 'bg-blue-600 text-white shadow-sm'
                                : 'border border-transparent text-gray-600 hover:bg-gray-100'
                        "
                        @click="emit('change-page', page)"
                    >
                        {{ page }}
                    </button>
                </template>
            </div>

            <button
                type="button"
                :disabled="disabled || currentPage >= lastPage"
                class="inline-flex items-center gap-1 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                @click="emit('change-page', currentPage + 1)"
            >
                Next
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </nav>
    </div>
</template>
