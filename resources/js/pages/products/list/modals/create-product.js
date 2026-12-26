import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { useForm } from '@inertiajs/vue3';

const DEFAULT_CATEGORIES = [
    'Beverages',
    'Canned Goods',
    'Coffee',
    'Condiments',
    'Noodles',
    'Snacks',
    'Toiletries',
];

const SKU_PREFIX_MAP = {
    Beverages: 'BEV',
    'Canned Goods': 'CAN',
    Coffee: 'COF',
    Condiments: 'CND',
    Noodles: 'NDL',
    Snacks: 'SNK',
    Toiletries: 'HYG',
};

const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_IMAGE_SIZE_BYTES = 2 * 1024 * 1024;

export function useCreateProduct(props, emit) {
    const form = useForm({
        name: '',
        sku: '',
        category: '',
        cost: '',
        price: '',
        stock: 0,
        tax_type: 'vatable',
        image_file: null,
    });

    const isCustomCategory = ref(false);
    const previewUrl = ref(null);
    const imageError = ref('');
    const fileInput = ref(null);

    const categoryOptions = computed(() => {
        const source =
            Array.isArray(props.categories) && props.categories.length > 0
                ? props.categories
                : DEFAULT_CATEGORIES;

        return Array.from(new Set(source.filter(Boolean))).sort((a, b) =>
            a.localeCompare(b)
        );
    });

    const vatPercent = computed(() => Math.round((Number(props.vatRate) || 0) * 100));
    const numericCost = computed(() => Math.max(0, Number(form.cost) || 0));
    const numericPrice = computed(() => Math.max(0, Number(form.price) || 0));
    const numericStock = computed(() => Math.max(0, parseInt(form.stock, 10) || 0));

    const hasBothAmounts = computed(
        () =>
            String(form.cost ?? '').trim() !== '' &&
            String(form.price ?? '').trim() !== '' &&
            !Number.isNaN(Number(form.cost)) &&
            !Number.isNaN(Number(form.price))
    );

    const netSellingPrice = computed(() => {
        const rate = Number(props.vatRate) || 0;
        if (form.tax_type === 'vatable' && rate > 0) {
            return Math.round((numericPrice.value / (1 + rate)) * 100) / 100;
        }
        return numericPrice.value;
    });

    const vatAmount = computed(() =>
        Math.round((numericPrice.value - netSellingPrice.value) * 100) / 100
    );

    const unitProfit = computed(() => {
        if (!hasBothAmounts.value) return 0;
        return Math.round((netSellingPrice.value - numericCost.value) * 100) / 100;
    });

    const marginPercent = computed(() => {
        if (!hasBothAmounts.value || netSellingPrice.value <= 0) return 0;
        return Math.round((unitProfit.value / netSellingPrice.value) * 1000) / 10;
    });

    const stockMeta = computed(() => {
        if (numericStock.value <= 0) {
            return { label: 'Out of Stock', classes: 'bg-red-50 text-red-700 border-red-200' };
        }
        if (numericStock.value <= 5) {
            return { label: 'Low Stock', classes: 'bg-amber-50 text-amber-700 border-amber-200' };
        }
        return { label: 'In Stock', classes: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
    });

    const taxOptions = computed(() => [
        {
            value: 'vatable',
            label: 'VATable',
            desc: vatPercent.value > 0 ? `Includes ${vatPercent.value}% VAT` : 'Standard taxable item',
        },
        {
            value: 'vat_exempt',
            label: 'VAT-Exempt',
            desc: 'Exempt from VAT',
        },
        {
            value: 'zero_rated',
            label: 'Zero-Rated',
            desc: '0% VAT rate',
        },
    ]);

    const formatPeso = (value) =>
        Number(value || 0).toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });

    const clearPreview = () => {
        if (previewUrl.value) {
            URL.revokeObjectURL(previewUrl.value);
            previewUrl.value = null;
        }
    };

    const clearFileInput = () => {
        if (fileInput.value) {
            fileInput.value.value = '';
        }
    };

    const resetForm = () => {
        clearPreview();
        clearFileInput();
        imageError.value = '';
        isCustomCategory.value = false;
        form.reset();
        form.clearErrors();
    };

    const closeModal = () => {
        if (form.processing) return;
        emit('close');
    };

    const toggleCustomCategory = () => {
        isCustomCategory.value = !isCustomCategory.value;
        form.category = '';
        form.clearErrors('category');
    };

    const generateSku = () => {
        const cleanCategory = form.category.trim();
        const prefix =
            SKU_PREFIX_MAP[cleanCategory] ||
            cleanCategory.replace(/[^a-zA-Z0-9]/g, '').slice(0, 3).toUpperCase() ||
            'ITM';
        const digits = String(Math.floor(100 + Math.random() * 900));

        form.sku = `${prefix}-${digits}`;
        form.clearErrors('sku');
    };

    const onFileSelected = (event) => {
        const file = event.target?.files?.[0];
        clearFileInput();
        if (!file) return;

        if (!ALLOWED_IMAGE_TYPES.includes(file.type)) {
            imageError.value = 'Please select a JPG, PNG, or WEBP image.';
            return;
        }

        if (file.size > MAX_IMAGE_SIZE_BYTES) {
            imageError.value = 'Image must be 2 MB or smaller.';
            return;
        }

        imageError.value = '';
        form.clearErrors('image_file');
        clearPreview();
        form.image_file = file;
        previewUrl.value = URL.createObjectURL(file);
    };

    const removeImage = () => {
        clearPreview();
        clearFileInput();
        imageError.value = '';
        form.image_file = null;
        form.clearErrors('image_file');
    };

    const validate = () => {
        form.clearErrors();
        let valid = true;

        if (!form.name.trim()) {
            form.setError('name', 'Product name is required.');
            valid = false;
        }
        if (!form.sku.trim()) {
            form.setError('sku', 'SKU is required.');
            valid = false;
        }
        if (!form.category.trim()) {
            form.setError('category', 'Please select or enter a category.');
            valid = false;
        }
        if (String(form.cost ?? '').trim() === '' || Number.isNaN(Number(form.cost)) || Number(form.cost) < 0) {
            form.setError('cost', 'Enter a valid unit cost (0 or higher).');
            valid = false;
        }
        if (String(form.price ?? '').trim() === '' || Number.isNaN(Number(form.price)) || Number(form.price) < 0) {
            form.setError('price', 'Enter a valid selling price (0 or higher).');
            valid = false;
        }
        const parsedStock = Number(form.stock);
        if (String(form.stock ?? '').trim() === '' || !Number.isInteger(parsedStock) || parsedStock < 0) {
            form.setError('stock', 'Stock must be a whole number (0 or higher).');
            valid = false;
        }

        return valid;
    };

    const submit = () => {
        if (form.processing || !validate()) return;

        const savedName = form.name.trim();

        form.transform((data) => {
            const payload = {
                name: data.name.trim(),
                sku: data.sku.trim(),
                category: data.category.trim(),
                cost: Number(data.cost),
                price: Number(data.price),
                stock: Number(data.stock),
                tax_type: data.tax_type,
            };

            if (data.image_file) {
                payload.image_file = data.image_file;
            }

            return payload;
        }).post(props.saveUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                resetForm();
                emit('created', savedName);
                emit('close');
            },
        });
    };

    watch(
        () => props.show,
        (isVisible) => {
            if (isVisible) {
                resetForm();
            }
        }
    );

    const handleKeydown = (event) => {
        if (event.key === 'Escape' && props.show) {
            closeModal();
        }
    };

    onMounted(() => {
        window.addEventListener('keydown', handleKeydown);
    });

    onBeforeUnmount(() => {
        window.removeEventListener('keydown', handleKeydown);
        clearPreview();
    });

    return {
        form,
        isCustomCategory,
        previewUrl,
        imageError,
        fileInput,
        categoryOptions,
        vatPercent,
        vatAmount,
        hasBothAmounts,
        unitProfit,
        marginPercent,
        stockMeta,
        taxOptions,
        formatPeso,
        closeModal,
        toggleCustomCategory,
        generateSku,
        onFileSelected,
        removeImage,
        submit,
    };
}
