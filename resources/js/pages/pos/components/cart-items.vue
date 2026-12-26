<script setup>
import { computed } from 'vue';

const props = defineProps({
    cart: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['update-qty', 'remove-item']);

const formatPeso = (val) =>
    Number(val || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const totalUnits = computed(() =>
    props.cart.reduce((sum, item) => sum + (Number(item.qty) || 0), 0)
);
</script>

<template>
    <div class="flex flex-col gap-3">
        <!-- Empty state -->
        <div
            v-if="cart.length === 0"
            class="rounded-lg border border-dashed border-gray-300 px-4 py-10 text-center text-sm text-gray-400"
        >
            No items selected yet.
        </div>

        <!-- Selected items list -->
        <div
            v-else
            class="max-h-56 overflow-y-auto rounded-lg border border-gray-200 divide-y divide-gray-100 px-3"
        >
            <div
                v-for="item in cart"
                :key="item.id"
                class="py-2.5 flex flex-col gap-1.5"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-800 leading-tight truncate">
                            {{ item.name }}
                        </p>
                        <p class="text-xs text-gray-400">
                            ₱ {{ formatPeso(item.price) }} each
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Remove item"
                        class="text-gray-300 hover:text-red-500 p-0.5 shrink-0 cursor-pointer"
                        @click="emit('remove-item', item.id)"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <div class="inline-flex items-center rounded-md border border-gray-300 overflow-hidden">
                        <button
                            type="button"
                            class="w-7 h-7 flex items-center justify-center text-gray-600 hover:bg-gray-100 text-sm font-bold cursor-pointer"
                            @click="emit('update-qty', { id: item.id, qty: item.qty - 1 })"
                        >
                            −
                        </button>
                        <input
                            type="number"
                            min="1"
                            :max="item.stock"
                            :value="item.qty"
                            class="w-10 h-7 text-center text-xs font-semibold text-gray-800 border-x border-gray-200 focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                            @change="emit('update-qty', { id: item.id, qty: $event.target.value })"
                        />
                        <button
                            type="button"
                            :disabled="item.stock !== undefined && item.qty >= item.stock"
                            class="w-7 h-7 flex items-center justify-center text-gray-600 hover:bg-gray-100 text-sm font-bold cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                            @click="emit('update-qty', { id: item.id, qty: item.qty + 1 })"
                        >
                            +
                        </button>
                    </div>

                    <span class="text-sm font-semibold text-gray-900">
                        ₱ {{ formatPeso(item.price * item.qty) }}
                    </span>
                </div>
            </div>
        </div>

        <p class="text-xs text-gray-500 border-b border-gray-200 pb-2.5">
            {{ totalUnits }} {{ totalUnits === 1 ? 'item' : 'items' }} selected
        </p>
    </div>
</template>
