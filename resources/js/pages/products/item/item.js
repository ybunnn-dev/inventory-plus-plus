import { ref, computed, watch, onBeforeUnmount } from 'vue';
import { router, useForm } from '@inertiajs/vue3';

export const DEFAULT_CATEGORIES = [
    'Beverages',
    'Canned Goods',
    'Coffee',
    'Condiments',
    'Noodles',
    'Snacks',
    'Toiletries',
];

export const SKU_PREFIX_MAP = {
    Beverages: 'BEV',
    'Canned Goods': 'CAN',
    Coffee: 'COF',
    Condiments: 'CND',
    Noodles: 'NDL',
    Snacks: 'SNK',
    Toiletries: 'HYG',
};

const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

export const getTaxKey = (item) => {
    if (!item) return 'vatable';
    if (item.tax_type) return item.tax_type;
    if (item.is_zero_rated) return 'zero_rated';
    if (item.is_vat_exempt) return 'vat_exempt';
    return 'vatable';
};

export const formatPeso = (value) =>
    Number(value || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

export const calculateVatPreview = (grossPrice, taxType, vatRate) => {
    const gross = Math.max(0, Number(grossPrice) || 0);

    if (taxType === 'zero_rated') {
        return { vatableSales: 0, vatAmount: 0, zeroRatedSales: gross, vatExemptSales: 0, netOfVat: gross, gross };
    }

    if (taxType === 'vat_exempt') {
        return { vatableSales: 0, vatAmount: 0, zeroRatedSales: 0, vatExemptSales: gross, netOfVat: gross, gross };
    }

    if (vatRate > 0) {
        const vatableSales = Math.round((gross / (1 + vatRate)) * 100) / 100;
        const vatAmount = Math.round((gross - vatableSales) * 100) / 100;
        return { vatableSales, vatAmount, zeroRatedSales: 0, vatExemptSales: 0, netOfVat: vatableSales, gross };
    }

    return { vatableSales: gross, vatAmount: 0, zeroRatedSales: 0, vatExemptSales: 0, netOfVat: gross, gross };
};

export const buildSkuFromCategory = (categoryName) => {
    const cat = String(categoryName || '').trim();
    const prefix =
        SKU_PREFIX_MAP[cat] ||
        (cat.replace(/[^a-zA-Z0-9]/g, '').slice(0, 3).toUpperCase() || 'ITM');
    const digits = String(Math.floor(100 + Math.random() * 900));

    return `${prefix}-${digits}`;
};

export function useProductItem(props) {
    const resolvedProduct = computed(() => props.product ?? null);
    const isEdit = computed(() => Boolean(resolvedProduct.value));

    const categoryOptions = computed(() => {
        const base =
            Array.isArray(props.categories) && props.categories.length > 0
                ? props.categories
                : DEFAULT_CATEGORIES;
        const unique = new Set(base);

        if (resolvedProduct.value?.category) {
            unique.add(resolvedProduct.value.category);
        }

        return Array.from(unique).sort((a, b) => a.localeCompare(b));
    });

    const localPreviewUrl = ref(null);
    const imageError = ref('');
    const brokenPreview = ref(false);
    const deleting = ref(false);
    const showDeleteModal = ref(false);
    const statusMessage = ref(null);

    const localLogs = ref(Array.isArray(props.inventoryLogs) ? [...props.inventoryLogs] : []);
    const batchModalOpen = ref(false);
    const batchModalMode = ref('add');
    const editingLog = ref(null);
    const deletingLog = ref(null);
    const batchSubmitting = ref(false);

    let statusTimeout = null;

    const form = useForm({
        name: resolvedProduct.value?.name ?? '',
        sku: resolvedProduct.value?.sku ?? '',
        category: resolvedProduct.value?.category ?? '',
        cost: resolvedProduct.value?.cost ?? '',
        price: resolvedProduct.value?.price ?? '',
        stock: resolvedProduct.value?.stock ?? 0,
        tax_type: getTaxKey(resolvedProduct.value),
        image_file: null,
        remove_image: false,
    });

    const clearLocalPreview = () => {
        if (localPreviewUrl.value) {
            URL.revokeObjectURL(localPreviewUrl.value);
            localPreviewUrl.value = null;
        }
    };

    const showStatus = (type, text) => {
        clearTimeout(statusTimeout);
        statusMessage.value = { type, text };
        statusTimeout = setTimeout(() => {
            if (statusMessage.value?.text === text) {
                statusMessage.value = null;
            }
        }, 4500);
    };

    const syncProductState = (item) => {
        clearLocalPreview();
        imageError.value = '';
        form.clearErrors();

        form.name = item?.name ?? '';
        form.sku = item?.sku ?? '';
        form.category = item?.category ?? '';
        form.cost = item?.cost ?? '';
        form.price = item?.price ?? '';
        form.stock = item?.stock ?? 0;
        form.tax_type = getTaxKey(item);
        form.image_file = null;
        form.remove_image = false;
    };

    watch(resolvedProduct, syncProductState, { immediate: true });

    watch(
        () => props.inventoryLogs,
        (logs) => {
            localLogs.value = Array.isArray(logs) ? [...logs] : [];
        }
    );

    const previewImage = computed(() => {
        if (localPreviewUrl.value) return localPreviewUrl.value;
        if (!form.remove_image && resolvedProduct.value?.image && !brokenPreview.value) {
            return resolvedProduct.value.image;
        }
        return null;
    });

    watch(previewImage, () => {
        brokenPreview.value = false;
    });

    const hasCostInput = computed(
        () =>
            form.cost !== '' &&
            form.cost !== null &&
            form.cost !== undefined &&
            !Number.isNaN(Number(form.cost))
    );

    const numericCost = computed(() => Math.max(0, Number(form.cost) || 0));
    const numericPrice = computed(() => Math.max(0, Number(form.price) || 0));
    const numericStock = computed(() => Math.max(0, parseInt(form.stock, 10) || 0));
    const vatPercent = computed(() => Math.round(props.vatRate * 100));

    const vatPreview = computed(() =>
        calculateVatPreview(numericPrice.value, form.tax_type, props.vatRate)
    );

    const unitProfit = computed(
        () => Math.round((vatPreview.value.netOfVat - numericCost.value) * 100) / 100
    );

    const marginPercent = computed(() => {
        const net = vatPreview.value.netOfVat;
        if (!hasCostInput.value || net <= 0) return 0;
        return Math.round((unitProfit.value / net) * 1000) / 10;
    });

    const inventoryValue = computed(
        () => Math.round(numericStock.value * numericCost.value * 100) / 100
    );

    const updateField = (field, value) => {
        form[field] = value;
        form.clearErrors(field);
    };

    const onFileSelected = (file) => {
        if (!ALLOWED_IMAGE_TYPES.includes(file.type)) {
            imageError.value = 'Please select a JPG, PNG, or WEBP image.';
            return;
        }
        if (file.size > MAX_IMAGE_BYTES) {
            imageError.value = 'Image must be 2 MB or smaller.';
            return;
        }

        imageError.value = '';
        clearLocalPreview();
        form.image_file = file;
        form.remove_image = false;
        localPreviewUrl.value = URL.createObjectURL(file);
    };

    const removeImage = () => {
        clearLocalPreview();
        imageError.value = '';
        form.image_file = null;
        form.remove_image = true;
    };

    const generateSku = () => {
        form.sku = buildSkuFromCategory(form.category);
        form.clearErrors('sku');
    };

    const openAddBatchModal = () => {
        if (!isEdit.value) return;
        batchModalMode.value = 'add';
        editingLog.value = null;
        batchModalOpen.value = true;
    };

    const openEditLogModal = (log) => {
        batchModalMode.value = 'edit';
        editingLog.value = log;
        batchModalOpen.value = true;
    };

    const closeBatchModal = () => {
        batchModalOpen.value = false;
        editingLog.value = null;
    };

    const handleSaveBatch = (payload) => {
        if (batchSubmitting.value) return;

        const isEditingEntry = batchModalMode.value === 'edit' && payload.id !== null;
        const targetUrl = isEditingEntry
            ? props.batchBaseUrl
                ? `${props.batchBaseUrl}/${payload.id}`
                : null
            : props.batchStoreUrl;

        if (!targetUrl) {
            showStatus('error', 'Batch endpoint is not configured.');
            return;
        }

        batchSubmitting.value = true;
        const method = isEditingEntry ? 'put' : 'post';

        router[method](targetUrl, payload, {
            preserveScroll: true,
            onSuccess: () => {
                closeBatchModal();
                showStatus('success', isEditingEntry ? 'Inventory entry updated.' : 'Batch added.');
            },
            onError: (errors) => {
                const first = Object.values(errors)[0] ?? 'Failed to save inventory entry.';
                showStatus('error', first);
            },
            onFinish: () => {
                batchSubmitting.value = false;
            },
        });
    };

    const handleConfirmDeleteBatch = () => {
        if (!deletingLog.value || batchSubmitting.value || !props.batchBaseUrl) return;

        batchSubmitting.value = true;
        router.delete(`${props.batchBaseUrl}/${deletingLog.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                deletingLog.value = null;
                showStatus('success', 'Inventory entry deleted.');
            },
            onError: (errors) => {
                const first = Object.values(errors)[0] ?? 'Failed to delete inventory entry.';
                showStatus('error', first);
            },
            onFinish: () => {
                batchSubmitting.value = false;
            },
        });
    };

    const submit = () => {
        if (form.processing || !props.saveUrl) return;

        form.transform((data) => {
            const mapped = {
                ...data,
                name: data.name.trim(),
                sku: data.sku.trim(),
                category: data.category.trim(),
                cost:
                    data.cost === '' || data.cost === null || data.cost === undefined
                        ? null
                        : Number(data.cost),
                price: Number(data.price),
                stock: Number(data.stock),
                is_vat_exempt: data.tax_type === 'vat_exempt',
                is_zero_rated: data.tax_type === 'zero_rated',
            };

            if (isEdit.value) {
                mapped._method = 'put';
            }

            return mapped;
        }).post(props.saveUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                clearLocalPreview();
                form.image_file = null;
                form.remove_image = false;
                showStatus('success', isEdit.value ? 'Product updated.' : 'Product saved.');
            },
            onError: (errors) => {
                showStatus(
                    'error',
                    errors.general || 'Please fix the highlighted fields and try again.'
                );
            },
        });
    };

    const confirmDelete = () => {
        if (!isEdit.value || deleting.value || !props.deleteUrl) return;

        deleting.value = true;
        router.delete(props.deleteUrl, {
            onError: (errors) => {
                const first = Object.values(errors)[0] ?? 'Failed to delete product.';
                showStatus('error', first);
            },
            onFinish: () => {
                deleting.value = false;
                showDeleteModal.value = false;
            },
        });
    };

    onBeforeUnmount(() => {
        clearLocalPreview();
        clearTimeout(statusTimeout);
    });

    return {
        resolvedProduct,
        isEdit,
        categoryOptions,
        form,
        previewImage,
        imageError,
        brokenPreview,
        deleting,
        showDeleteModal,
        statusMessage,
        localLogs,
        batchModalOpen,
        batchModalMode,
        editingLog,
        deletingLog,
        batchSubmitting,
        hasCostInput,
        numericCost,
        numericPrice,
        numericStock,
        vatPercent,
        vatPreview,
        unitProfit,
        marginPercent,
        inventoryValue,
        updateField,
        onFileSelected,
        removeImage,
        generateSku,
        openAddBatchModal,
        openEditLogModal,
        closeBatchModal,
        handleSaveBatch,
        handleConfirmDeleteBatch,
        submit,
        confirmDelete,
    };
}
