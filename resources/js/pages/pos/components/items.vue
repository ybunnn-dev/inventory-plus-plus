<script setup>
import { ref, watch, nextTick, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({
    search: {
        type: String,
        default: '',
    },
    items: {
        type: Array,
        default: () => [],
    },
    cartQuantities: {
        type: Object,
        default: () => ({}),
    },
    loading: {
        type: Boolean,
        default: false,
    },
    hasMore: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:search', 'select-item', 'load-more']);

const scrollContainer = ref(null);
const sentinel = ref(null);
const brokenImages = ref({});

let observer = null;

const formatPeso = (value) =>
    Number(value || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const setupObserver = () => {
    if (observer) observer.disconnect();
    if (!scrollContainer.value || !sentinel.value) return;

    observer = new IntersectionObserver(
        (entries) => {
            if (entries[0].isIntersecting && props.hasMore && !props.loading) {
                emit('load-more');
            }
        },
        {
            root: scrollContainer.value,
            rootMargin: '120px',
        }
    );

    observer.observe(sentinel.value);
};

// Re-evaluate intersection after each batch finishes loading (helps tall viewports)
watch(
    () => [props.loading, props.items.length, props.hasMore],
    async () => {
        await nextTick();
        if (observer && sentinel.value) {
            observer.unobserve(sentinel.value);
            if (props.hasMore) {
                observer.observe(sentinel.value);
            }
        }
    }
);

onMounted(() => {
    setupObserver();
});

onBeforeUnmount(() => {
    if (observer) observer.disconnect();
});
</script>

<template>
    <div class="flex flex-col gap-3 min-w-0">
        <!-- Search bar -->
        <div class="relative w-full max-w-md">
            <svg
                class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                viewBox="0 0 24 24"
            >
                <circle cx="11" cy="11" r="7" />
                <path stroke-linecap="round" d="M20 20l-3.5-3.5" />
            </svg>

            <input
                :value="search"
                type="text"
                placeholder="Search item name or SKU"
                class="w-full rounded-lg border border-gray-300 bg-white pl-10 pr-9 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                @input="emit('update:search', $event.target.value)"
            />

            <button
                v-if="search"
                type="button"
                aria-label="Clear search"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 p-1"
                @click="emit('update:search', '')"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Scrollable 3-column product grid -->
        <div
            ref="scrollContainer"
            class="h-[640px] xl:h-[calc(100vh-11rem)] overflow-y-auto rounded-xl border border-gray-200 bg-white p-4 shadow-sm"
        >
            <div
                v-if="!loading && items.length === 0"
                class="h-full flex flex-col items-center justify-center text-center text-gray-400 py-12"
            >
                <svg class="w-10 h-10 mb-2 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10" />
                </svg>
                <p class="text-sm font-medium text-gray-500">No items found</p>
                <p class="text-xs text-gray-400 mt-0.5">Try searching another name or SKU.</p>
            </div>

            <div
                v-else
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5"
            >
                <button
                    v-for="item in items"
                    :key="item.id"
                    type="button"
                    :disabled="item.stock !== undefined && item.stock <= 0"
                    class="group relative flex flex-col rounded-xl border p-3 text-left transition focus:outline-none focus:ring-2 focus:ring-blue-200"
                    :class="[
                        item.stock !== undefined && item.stock <= 0
                            ? 'border-gray-200 bg-gray-50 opacity-60 cursor-not-allowed'
                            : cartQuantities[item.id]
                              ? 'border-blue-500 bg-blue-50/30 shadow-sm hover:bg-blue-50/50 cursor-pointer'
                              : 'border-gray-200 bg-white hover:border-blue-400 hover:shadow-sm cursor-pointer',
                    ]"
                    @click="emit('select-item', item)"
                >
                    <!-- Quantity in cart badge -->
                    <span
                        v-if="cartQuantities[item.id]"
                        class="absolute top-2 right-2 z-10 inline-flex items-center justify-center min-w-[1.5rem] h-6 px-1.5 rounded-full bg-blue-600 text-white text-xs font-bold shadow"
                    >
                        {{ cartQuantities[item.id] }}
                    </span>

                    <!-- Product image -->
                    <div class="w-full aspect-[4/3] rounded-lg bg-gray-100 overflow-hidden flex items-center justify-center mb-2.5">
                        <img
                            v-if="item.image && !brokenImages[item.id]"
                            :src="item.image"
                            :alt="item.name"
                            loading="lazy"
                            class="w-full h-full object-contain p-2 transition-transform duration-150 group-hover:scale-105"
                            @error="brokenImages[item.id] = true"
                        />
                        <svg
                            v-else
                            class="w-10 h-10 text-gray-300"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10" />
                        </svg>
                    </div>

                    <!-- Product name -->
                    <h3 class="text-sm font-semibold text-gray-800 text-center leading-snug line-clamp-2 min-h-[2.5rem] mb-2">
                        {{ item.name }}
                    </h3>

                    <!-- Category, price & stock -->
                    <div class="mt-auto pt-2 border-t border-gray-100 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 min-w-0 text-xs text-gray-500">
                            <svg class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="currentColor" viewBox="0 0 16 16">
                                <rect x="1" y="1" width="6" height="6" rx="1" />
                                <rect x="9" y="1" width="6" height="6" rx="1" />
                                <rect x="1" y="9" width="6" height="6" rx="1" />
                                <rect x="9" y="9" width="6" height="6" rx="1" />
                            </svg>
                            <span class="truncate">{{ item.category || 'General' }}</span>
                        </div>

                        <span class="text-sm font-bold text-gray-900 shrink-0">
                            ₱ {{ formatPeso(item.price) }}
                        </span>
                    </div>

                    <div
                        v-if="item.stock !== undefined"
                        class="mt-1 flex items-center justify-between text-[11px]"
                    >
                        <span class="text-gray-400 truncate">{{ item.sku }}</span>
                        <span
                            :class="
                                item.stock <= 0
                                    ? 'text-red-500 font-semibold'
                                    : item.stock <= 5
                                      ? 'text-amber-600 font-medium'
                                      : 'text-gray-400'
                            "
                        >
                            {{ item.stock <= 0 ? 'Out of stock' : `${item.stock} in stock` }}
                        </span>
                    </div>
                </button>
            </div>

            <!-- Lazy load sentinel -->
            <div ref="sentinel" class="py-4 flex items-center justify-center text-xs text-gray-400">
                <div v-if="loading" class="flex items-center gap-2 text-blue-600 font-medium">
                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                    </svg>
                    Loading more items...
                </div>
                <span v-else-if="!hasMore && items.length > 0">
                    All items loaded
                </span>
            </div>
        </div>
    </div>
</template>
