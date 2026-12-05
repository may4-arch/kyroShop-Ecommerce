<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import { formatIdr } from '@/utils/currency';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    mode: {
        type: String,
        default: 'cart',
    },
    items: {
        type: Array,
        default: () => [],
    },
    addresses: {
        type: Array,
        default: () => [],
    },
    locations: {
        type: Array,
        default: () => [],
    },
    shippingMethods: {
        type: Array,
        default: () => [],
    },
    vouchers: {
        type: Array,
        default: () => [],
    },
});

const localItems = ref(
    props.items.map((item) => ({
        ...item,
        quantity: Number(item.quantity ?? 1),
    })),
);

watch(
    () => props.items,
    (next) => {
        localItems.value = next.map((item) => ({
            ...item,
            quantity: Number(item.quantity ?? 1),
        }));
    },
);

const selectedAddressId = ref(props.addresses[0]?.id ?? null);
watch(
    () => props.addresses,
    (list) => {
        if (
            list.length > 0 &&
            !list.some((addr) => addr.id === selectedAddressId.value)
        ) {
            selectedAddressId.value = list[0].id;
        }
    },
);

const selectedShippingId = ref(props.shippingMethods[0]?.id ?? null);
const useInsurance = ref(false);
const note = ref('');
const showNoteInput = ref(false);

const paymentMethods = [
    { id: 'bri_va', badge: 'BRIVA', label: 'BRI Virtual Account' },
    {
        id: 'retail',
        badge: 'RETAIL',
        label: 'Alfamart / Alfamidi / Lawson / Dan+Dan',
    },
    { id: 'mandiri_va', badge: 'MANDIRI', label: 'Mandiri Virtual Account' },
    { id: 'bca_va', badge: 'BCA', label: 'BCA Virtual Account' },
    { id: 'bni_va', badge: 'BNI', label: 'BNI Virtual Account' },
    { id: 'qris', badge: 'QRIS', label: 'QRIS' },
];

const selectedPaymentMethod = ref('bri_va');
const selectedVoucherId = ref(null);

const showAddressModal = ref(false);
const showAddAddressForm = ref(false);
const showVoucherModal = ref(false);
const paymentNotice = ref('');

const selectedAddress = computed(() =>
    props.addresses.find((addr) => addr.id === selectedAddressId.value) ?? null,
);

const selectedShipping = computed(() =>
    props.shippingMethods.find((s) => s.id === selectedShippingId.value) ?? null,
);

const selectedVoucher = computed(() =>
    props.vouchers.find((v) => v.id === selectedVoucherId.value) ?? null,
);

const estimatedArrival = computed(() => {
    const start = new Date();
    start.setDate(start.getDate() + 2);
    const end = new Date();
    end.setDate(end.getDate() + 4);

    const month = end.toLocaleDateString('id-ID', { month: 'short' });
    if (start.getMonth() === end.getMonth()) {
        return `Estimasi tiba ${start.getDate()} - ${end.getDate()} ${month}`;
    }

    const startMonth = start.toLocaleDateString('id-ID', { month: 'short' });
    return `Estimasi tiba ${start.getDate()} ${startMonth} - ${end.getDate()} ${month}`;
});

const getActiveProductVoucher = (product) => {
    const list = product?.product_vouchers ?? [];
    if (!list.length) {
        return null;
    }

    return [...list].sort(
        (a, b) => Number(a.total_price) - Number(b.total_price),
    )[0];
};

const isItemPromoApplicable = (item) => {
    const promo = getActiveProductVoucher(item.product);
    if (!promo) {
        return false;
    }

    return (
        item.quantity >= Number(promo.qty_min ?? 1) &&
        item.quantity <= Number(promo.qty_max ?? Infinity)
    );
};

const getItemUnitFinalPrice = (item) => {
    const normal = Number(item.product?.sales_price ?? 0);
    if (isItemPromoApplicable(item)) {
        return Number(getActiveProductVoucher(item.product).total_price ?? normal);
    }

    return normal;
};

const updateItemQty = (item, nextQty) => {
    const maxStock = Math.max(1, Number(item.product?.stock ?? 1));
    const clamped = Math.min(Math.max(1, Number(nextQty) || 1), maxStock);
    if (clamped === item.quantity) {
        return;
    }

    item.quantity = clamped;

    if (item.cart_item_id) {
        router.put(
            route('cart.update', item.cart_item_id),
            { quantity: clamped },
            { preserveScroll: true, preserveState: true },
        );
    }
};

const totalQuantity = computed(() =>
    localItems.value.reduce((sum, item) => sum + Number(item.quantity), 0),
);

const rawSubtotal = computed(() =>
    localItems.value.reduce(
        (sum, item) =>
            sum + Number(item.product?.sales_price ?? 0) * Number(item.quantity),
        0,
    ),
);

const subtotalAfterItemPromo = computed(() =>
    localItems.value.reduce(
        (sum, item) => sum + getItemUnitFinalPrice(item) * Number(item.quantity),
        0,
    ),
);

const itemDiscount = computed(() =>
    Math.max(0, rawSubtotal.value - subtotalAfterItemPromo.value),
);

const orderVoucherDiscount = computed(() => {
    if (!selectedVoucher.value) {
        return 0;
    }

    const minOrder = Number(selectedVoucher.value.min_order ?? 0);
    if (subtotalAfterItemPromo.value < minOrder) {
        return 0;
    }

    const val = Number(selectedVoucher.value.value ?? 0);
    if (selectedVoucher.value.type === 'percent') {
        return Math.round(subtotalAfterItemPromo.value * (val / 100) * 100) / 100;
    }

    return Math.min(subtotalAfterItemPromo.value, val);
});

const shippingCost = computed(() => 0);
const insuranceCost = computed(() => (useInsurance.value ? 500 : 0));

const grandTotal = computed(() =>
    Math.max(
        0,
        subtotalAfterItemPromo.value -
            orderVoucherDiscount.value +
            shippingCost.value +
            insuranceCost.value,
    ),
);

const selectedProvince = ref('');
const addressForm = useForm({
    location_id: '',
    recipient_name: '',
    phone: '',
    address: '',
    postal_code: '',
});

const provinces = computed(() => [
    ...new Set(props.locations.map((loc) => loc.province)),
]);

const filteredCities = computed(() =>
    selectedProvince.value
        ? props.locations.filter((loc) => loc.province === selectedProvince.value)
        : [],
);

watch(selectedProvince, () => {
    addressForm.location_id = '';
});

const submitNewAddress = () => {
    addressForm.post(route('checkout.addresses.store'), {
        preserveScroll: true,
        onSuccess: () => {
            addressForm.reset();
            selectedProvince.value = '';
            showAddAddressForm.value = false;
            if (props.addresses.length > 0) {
                selectedAddressId.value = props.addresses[0].id;
            }
        },
    });
};

const handlePayNow = () => {
    paymentNotice.value = '';

    if (!selectedAddress.value) {
        paymentNotice.value = 'Silakan pilih atau tambahkan alamat pengiriman terlebih dahulu.';
        return;
    }

    if (props.shippingMethods.length > 0 && !selectedShipping.value) {
        paymentNotice.value = 'Silakan pilih metode pengiriman.';
        return;
    }

    const method = paymentMethods.find((m) => m.id === selectedPaymentMethod.value);
    paymentNotice.value = `Metode ${method?.label ?? 'Pembayaran'} dipilih — siap dihubungkan ke proses pembayaran.`;
};
</script>

<template>
    <div class="min-h-screen bg-[#F3F4F6] text-gray-800">
        <Head title="Checkout" />

        <!-- Minimal Checkout Header -->
        <header class="border-b border-gray-200 bg-white">
            <div
                class="mx-auto flex max-w-6xl items-center justify-between px-4 py-2.5 sm:px-6"
            >
                <Link :href="route('beranda')" class="shrink-0">
                    <img
                        src="/images/logo_withbackground.jpeg"
                        alt="kyroShop"
                        class="h-14 w-auto object-contain sm:h-16"
                    />
                </Link>

                <Link
                    :href="mode === 'cart' ? route('cart.index') : route('beranda')"
                    class="text-xs font-semibold text-gray-600 hover:text-[#005CE6] sm:text-sm"
                >
                    ← Kembali
                </Link>
            </div>
        </header>

        <!-- Main Checkout Container -->
        <main class="mx-auto max-w-6xl px-4 py-7 sm:px-6">
            <h1 class="mb-5 text-xl font-bold text-gray-900 sm:text-2xl">
                Checkout
            </h1>

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <!-- Left Column: Address + Items + Shipping + Note -->
                <div class="space-y-4 lg:col-span-7">
                    <!-- Card 1: ALAMAT PENGIRIMAN -->
                    <section class="rounded-xl border border-gray-200 bg-white p-5">
                        <p
                            class="text-[11px] font-bold uppercase tracking-wider text-gray-400"
                        >
                            Alamat Pengiriman
                        </p>

                        <div
                            v-if="selectedAddress"
                            class="mt-2.5 flex items-start justify-between gap-4"
                        >
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24"
                                        fill="currentColor"
                                        class="h-4 w-4 shrink-0 text-[#005CE6]"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            d="M11.54 22.351l.07.04.028.016a.76.76 0 00.723 0l.028-.015.071-.041a16.975 16.975 0 001.144-.742 19.58 19.58 0 002.683-2.282c1.944-1.99 3.963-4.98 3.963-8.827a8.25 8.25 0 00-16.5 0c0 3.846 2.02 6.837 3.963 8.827a19.58 19.58 0 002.682 2.282 16.975 16.975 0 001.145.742zM12 13.5a3 3 0 100-6 3 3 0 000 6z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    <p class="text-sm font-bold text-gray-900">
                                        Alamat · {{ selectedAddress.recipient_name }}
                                    </p>
                                </div>
                                <p class="mt-1 text-xs leading-relaxed text-gray-600">
                                    {{ selectedAddress.address }},
                                    {{ selectedAddress.location?.city }},
                                    {{ selectedAddress.location?.province
                                    }}{{
                                        selectedAddress.postal_code
                                            ? `, ${selectedAddress.postal_code}`
                                            : ''
                                    }},
                                    {{ selectedAddress.phone }}
                                </p>
                            </div>

                            <button
                                type="button"
                                @click="showAddressModal = true"
                                class="shrink-0 rounded-lg border border-gray-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-gray-700 hover:border-gray-400 focus:outline-none"
                            >
                                Ganti
                            </button>
                        </div>

                        <div
                            v-else
                            class="mt-3 flex items-center justify-between gap-4"
                        >
                            <p class="text-xs text-gray-500">
                                Belum ada alamat pengiriman tersimpan.
                            </p>
                            <button
                                type="button"
                                @click="
                                    showAddressModal = true;
                                    showAddAddressForm = true;
                                "
                                class="rounded-lg bg-[#005CE6] px-3.5 py-1.5 text-xs font-bold text-white focus:outline-none"
                            >
                                + Tambah Alamat
                            </button>
                        </div>
                    </section>

                    <!-- Card 2: Product Items + Shipping Selector + Note (Tanpa Nama Toko) -->
                    <section class="rounded-xl border border-gray-200 bg-white p-5">
                        <!-- Ordered Items -->
                        <div class="divide-y divide-gray-100">
                            <div
                                v-for="item in localItems"
                                :key="item.key"
                                class="flex items-start justify-between gap-4 py-3 first:pt-0 last:pb-0"
                            >
                                <div class="flex min-w-0 items-start gap-3.5">
                                    <div
                                        class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-100"
                                    >
                                        <img
                                            v-if="item.product?.image"
                                            :src="`/storage/${item.product.image}`"
                                            :alt="item.product.name"
                                            class="h-full w-full object-cover"
                                        />
                                        <span
                                            v-else
                                            class="px-1 text-center text-[10px] font-semibold text-gray-500"
                                        >
                                            {{ item.product?.category?.name ?? 'Produk' }}
                                        </span>
                                    </div>

                                    <div class="min-w-0">
                                        <p
                                            class="line-clamp-2 text-xs font-medium leading-relaxed text-gray-800 sm:text-sm"
                                        >
                                            {{ item.product?.name }}
                                        </p>
                                        <p
                                            v-if="isItemPromoApplicable(item)"
                                            class="mt-0.5 text-[11px] font-semibold text-rose-600"
                                        >
                                            Voucher Produk Aktif
                                        </p>
                                    </div>
                                </div>

                                <!-- Right: Price + Pill Quantity Stepper -->
                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-bold text-gray-900">
                                        {{
                                            formatIdr(
                                                getItemUnitFinalPrice(item) *
                                                    item.quantity,
                                            )
                                        }}
                                    </p>
                                    <p
                                        v-if="isItemPromoApplicable(item)"
                                        class="text-[11px] text-gray-400 line-through"
                                    >
                                        {{
                                            formatIdr(
                                                Number(item.product?.sales_price ?? 0) *
                                                    item.quantity,
                                            )
                                        }}
                                    </p>

                                    <div
                                        class="mt-2 inline-flex items-center rounded-full border border-gray-300 px-1 py-0.5"
                                    >
                                        <button
                                            type="button"
                                            :disabled="item.quantity <= 1"
                                            @click="updateItemQty(item, item.quantity - 1)"
                                            class="px-2 text-xs font-bold text-gray-500 focus:outline-none disabled:text-gray-300"
                                        >
                                            −
                                        </button>
                                        <span
                                            class="min-w-[24px] text-center text-xs font-semibold text-gray-800"
                                        >
                                            {{ item.quantity }}
                                        </span>
                                        <button
                                            type="button"
                                            :disabled="
                                                item.quantity >=
                                                (item.product?.stock ?? 1)
                                            "
                                            @click="updateItemQty(item, item.quantity + 1)"
                                            class="px-2 text-xs font-bold text-[#005CE6] focus:outline-none disabled:text-gray-300"
                                        >
                                            +
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Shipping Selector Box -->
                        <div class="mt-4 rounded-xl border border-gray-200">
                            <div class="p-3.5">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <select
                                            v-if="shippingMethods.length > 0"
                                            v-model="selectedShippingId"
                                            aria-label="Pilih metode pengiriman"
                                            class="w-full border-0 bg-transparent p-0 pr-6 text-xs font-bold text-gray-900 focus:ring-0 sm:text-sm"
                                        >
                                            <option
                                                v-for="method in shippingMethods"
                                                :key="method.id"
                                                :value="method.id"
                                            >
                                                {{ method.name }} ({{ formatIdr(0) }})
                                            </option>
                                        </select>
                                        <p
                                            v-else
                                            class="text-xs font-bold text-gray-900 sm:text-sm"
                                        >
                                            Standard ({{ formatIdr(0) }})
                                        </p>

                                        <p class="mt-0.5 text-xs text-gray-500">
                                            {{ estimatedArrival }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Insurance Row -->
                            <div
                                class="flex items-center justify-between border-t border-gray-100 px-3.5 py-2.5"
                            >
                                <label
                                    class="inline-flex cursor-pointer items-center gap-2 text-xs text-gray-700"
                                >
                                    <Checkbox
                                        name="insurance"
                                        v-model:checked="useInsurance"
                                        class="text-[#005CE6] focus:ring-[#005CE6]"
                                    />
                                    <span>
                                        <span class="underline">
                                            Pakai Asuransi Pengiriman
                                        </span>
                                        ({{ formatIdr(500) }})
                                    </span>
                                </label>
                            </div>
                        </div>

                        <!-- Kasih Catatan -->
                        <div class="mt-3 border-t border-gray-100 pt-3">
                            <button
                                v-if="!showNoteInput && !note"
                                type="button"
                                @click="showNoteInput = true"
                                class="flex w-full items-center justify-between text-xs text-gray-600 focus:outline-none"
                            >
                                <span class="inline-flex items-center gap-2 font-medium">
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="h-4 w-4 text-gray-400"
                                    >
                                        <path
                                            d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"
                                        />
                                        <polyline points="14 2 14 8 20 8" />
                                        <line x1="16" y1="13" x2="8" y2="13" />
                                        <line x1="16" y1="17" x2="8" y2="17" />
                                    </svg>
                                    Kasih Catatan
                                </span>
                                <span class="text-gray-400">0/200 ›</span>
                            </button>

                            <div v-else class="space-y-1">
                                <div
                                    class="flex items-center justify-between text-xs text-gray-500"
                                >
                                    <span class="font-medium text-gray-700">
                                        Catatan Pesanan
                                    </span>
                                    <span>{{ note.length }}/200</span>
                                </div>
                                <input
                                    v-model="note"
                                    type="text"
                                    maxlength="200"
                                    placeholder="Tulis catatan untuk penjual (opsional)..."
                                    class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                                />
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Right Column: Payment Methods, Promo, & Order Summary -->
                <div class="lg:col-span-5">
                    <div
                        class="overflow-hidden rounded-xl border border-gray-200 bg-white lg:sticky lg:top-6"
                    >
                        <!-- Payment Method Radio List -->
                        <div class="max-h-52 divide-y divide-gray-100 overflow-y-auto px-5">
                            <label
                                v-for="method in paymentMethods"
                                :key="method.id"
                                class="flex cursor-pointer items-center justify-between gap-3 py-3.5"
                            >
                                <div class="flex items-center gap-3">
                                    <span
                                        class="inline-flex w-14 justify-center rounded border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-[10px] font-extrabold tracking-tight text-[#005CE6]"
                                    >
                                        {{ method.badge }}
                                    </span>
                                    <span class="text-xs font-medium text-gray-800 sm:text-sm">
                                        {{ method.label }}
                                    </span>
                                </div>

                                <input
                                    v-model="selectedPaymentMethod"
                                    type="radio"
                                    name="payment_method"
                                    :value="method.id"
                                    class="h-4 w-4 border-gray-300 text-[#005CE6] focus:ring-[#005CE6]"
                                />
                            </label>
                        </div>

                        <!-- Promo Button & Discount Breakdown -->
                        <div class="border-t border-gray-100 px-5 py-4">
                            <button
                                type="button"
                                @click="showVoucherModal = true"
                                class="flex w-full items-center justify-between rounded-xl border border-blue-200 bg-blue-50/70 px-3.5 py-2.5 text-left focus:outline-none"
                            >
                                <span class="inline-flex items-center gap-2.5">
                                    <span
                                        class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-amber-400 text-xs font-black text-white"
                                    >
                                        %
                                    </span>
                                    <span class="text-xs font-semibold text-gray-800">
                                        {{
                                            selectedVoucher
                                                ? `Promo dipakai: ${selectedVoucher.code}`
                                                : 'Makin hemat pakai promo'
                                        }}
                                    </span>
                                </span>
                                <span class="text-sm font-bold text-gray-500">›</span>
                            </button>

                            <div
                                v-if="itemDiscount > 0 || orderVoucherDiscount > 0"
                                class="mt-3 space-y-1.5 text-xs"
                            >
                                <div
                                    v-if="itemDiscount > 0"
                                    class="flex items-center justify-between text-gray-600"
                                >
                                    <span>Diskon Barang</span>
                                    <span class="font-semibold text-[#005CE6]">
                                        {{ formatIdr(itemDiscount) }}
                                    </span>
                                </div>
                                <div
                                    v-if="orderVoucherDiscount > 0"
                                    class="flex items-center justify-between text-gray-600"
                                >
                                    <span>
                                        Voucher ({{ selectedVoucher?.code }})
                                    </span>
                                    <span class="font-semibold text-[#005CE6]">
                                        {{ formatIdr(orderVoucherDiscount) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Transaction Summary -->
                        <div class="border-t border-gray-100 px-5 py-4">
                            <h2 class="text-sm font-bold text-gray-900">
                                Cek ringkasan transaksimu, yuk
                            </h2>

                            <div class="mt-3 space-y-2 text-xs text-gray-600">
                                <div class="flex items-center justify-between">
                                    <span>
                                        Total Harga ({{ totalQuantity }} Barang)
                                    </span>
                                    <span class="font-medium text-gray-800">
                                        {{ formatIdr(rawSubtotal) }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <span>Total Ongkos Kirim</span>
                                    <span class="font-medium text-gray-800">
                                        {{ formatIdr(shippingCost) }}
                                    </span>
                                </div>

                                <div
                                    v-if="useInsurance"
                                    class="flex items-center justify-between"
                                >
                                    <span>Total Asuransi Pengiriman</span>
                                    <span class="font-medium text-gray-800">
                                        {{ formatIdr(insuranceCost) }}
                                    </span>
                                </div>

                                <div
                                    v-if="itemDiscount + orderVoucherDiscount > 0"
                                    class="flex items-center justify-between text-rose-600"
                                >
                                    <span>Total Diskon</span>
                                    <span class="font-semibold">
                                        -{{
                                            formatIdr(
                                                itemDiscount +
                                                    orderVoucherDiscount,
                                            )
                                        }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Total & Pay Button -->
                        <div class="border-t border-gray-200 bg-white px-5 py-4">
                            <div class="flex items-baseline justify-between">
                                <span class="text-sm font-bold text-gray-900">
                                    Total Tagihan
                                </span>
                                <span class="text-lg font-bold text-gray-900">
                                    {{ formatIdr(grandTotal) }}
                                </span>
                            </div>

                            <button
                                type="button"
                                @click="handlePayNow"
                                class="mt-3.5 flex w-full items-center justify-center gap-2 rounded-xl bg-[#005CE6] px-4 py-3 text-sm font-bold text-white hover:bg-[#004CC2] focus:outline-none"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    class="h-4 w-4"
                                >
                                    <path
                                        d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"
                                    />
                                    <path d="m9 12 2 2 4-4" />
                                </svg>
                                <span>Bayar Sekarang</span>
                            </button>

                            <p
                                v-if="paymentNotice"
                                class="mt-2.5 rounded-lg bg-blue-50 px-3 py-2 text-center text-xs font-medium text-[#005CE6]"
                            >
                                {{ paymentNotice }}
                            </p>

                            <p
                                class="mt-2.5 text-center text-[11px] leading-relaxed text-gray-400"
                            >
                                Dengan melanjutkan pembayaran, kamu menyetujui S&amp;K
                                <span class="underline">
                                    Asuransi Pengiriman &amp; Proteksi
                                </span>
                                .
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Modal Pilih / Tambah Alamat -->
        <div
            v-if="showAddressModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 px-4"
        >
            <div
                class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl border border-gray-200 bg-white p-5"
            >
                <div
                    class="flex items-center justify-between border-b border-gray-100 pb-3"
                >
                    <h3 class="text-base font-bold text-gray-900">
                        {{
                            showAddAddressForm
                                ? 'Tambah Alamat Baru'
                                : 'Pilih Alamat Pengiriman'
                        }}
                    </h3>
                    <button
                        type="button"
                        @click="
                            showAddressModal = false;
                            showAddAddressForm = false;
                        "
                        class="text-xs font-semibold text-gray-500 focus:outline-none"
                    >
                        Tutup
                    </button>
                </div>

                <!-- List Existing Addresses -->
                <div v-if="!showAddAddressForm" class="mt-4 space-y-3">
                    <div
                        v-for="addr in addresses"
                        :key="addr.id"
                        @click="
                            selectedAddressId = addr.id;
                            showAddressModal = false;
                        "
                        class="cursor-pointer rounded-xl border p-3.5"
                        :class="
                            selectedAddressId === addr.id
                                ? 'border-[#005CE6] bg-blue-50/40'
                                : 'border-gray-200 bg-white'
                        "
                    >
                        <p class="text-sm font-bold text-gray-900">
                            {{ addr.recipient_name }}
                            <span class="font-normal text-gray-500">
                                ({{ addr.phone }})
                            </span>
                        </p>
                        <p class="mt-1 text-xs text-gray-600">
                            {{ addr.address }}, {{ addr.location?.city }},
                            {{ addr.location?.province }}
                            {{ addr.postal_code ? `, ${addr.postal_code}` : '' }}
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="showAddAddressForm = true"
                        class="w-full rounded-lg border border-dashed border-[#005CE6] py-2.5 text-xs font-bold text-[#005CE6] focus:outline-none"
                    >
                        + Tambah Alamat Baru
                    </button>
                </div>

                <!-- Add New Address Form -->
                <form
                    v-else
                    @submit.prevent="submitNewAddress"
                    class="mt-4 space-y-3"
                >
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600">
                                Nama Penerima
                            </label>
                            <input
                                v-model="addressForm.recipient_name"
                                type="text"
                                required
                                maxlength="100"
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs"
                            />
                            <InputError
                                class="mt-1"
                                :message="addressForm.errors.recipient_name"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600">
                                Nomor Telepon
                            </label>
                            <input
                                v-model="addressForm.phone"
                                type="tel"
                                required
                                maxlength="20"
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs"
                            />
                            <InputError
                                class="mt-1"
                                :message="addressForm.errors.phone"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600">
                                Provinsi
                            </label>
                            <select
                                v-model="selectedProvince"
                                required
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs"
                            >
                                <option value="" disabled>Pilih Provinsi</option>
                                <option
                                    v-for="prov in provinces"
                                    :key="prov"
                                    :value="prov"
                                >
                                    {{ prov }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600">
                                Kota / Kabupaten
                            </label>
                            <select
                                v-model="addressForm.location_id"
                                :disabled="!selectedProvince"
                                required
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs"
                            >
                                <option value="" disabled>Pilih Kota</option>
                                <option
                                    v-for="loc in filteredCities"
                                    :key="loc.id"
                                    :value="loc.id"
                                >
                                    {{ loc.city }}
                                </option>
                            </select>
                            <InputError
                                class="mt-1"
                                :message="addressForm.errors.location_id"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-600">
                                Alamat Lengkap
                            </label>
                            <textarea
                                v-model="addressForm.address"
                                rows="2"
                                required
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs"
                            />
                            <InputError
                                class="mt-1"
                                :message="addressForm.errors.address"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600">
                                Kode Pos (Opsional)
                            </label>
                            <input
                                v-model="addressForm.postal_code"
                                type="text"
                                maxlength="10"
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs"
                            />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            v-if="addresses.length > 0"
                            type="button"
                            @click="showAddAddressForm = false"
                            class="rounded-lg border border-gray-300 px-3.5 py-2 text-xs font-semibold text-gray-700"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="addressForm.processing"
                            class="rounded-lg bg-[#005CE6] px-4 py-2 text-xs font-bold text-white"
                        >
                            Simpan Alamat
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Pilih Promo / Voucher -->
        <div
            v-if="showVoucherModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 px-4"
        >
            <div
                class="max-h-[85vh] w-full max-w-md overflow-y-auto rounded-xl border border-gray-200 bg-white p-5"
            >
                <div
                    class="flex items-center justify-between border-b border-gray-100 pb-3"
                >
                    <h3 class="text-base font-bold text-gray-900">
                        Pakai Promo / Voucher
                    </h3>
                    <button
                        type="button"
                        @click="showVoucherModal = false"
                        class="text-xs font-semibold text-gray-500 focus:outline-none"
                    >
                        Tutup
                    </button>
                </div>

                <div v-if="vouchers.length === 0" class="py-8 text-center text-xs text-gray-500">
                    Belum ada voucher tersedia saat ini.
                </div>

                <div v-else class="mt-4 space-y-2.5">
                    <button
                        v-for="voucher in vouchers"
                        :key="voucher.id"
                        type="button"
                        :disabled="
                            subtotalAfterItemPromo < Number(voucher.min_order ?? 0)
                        "
                        @click="
                            selectedVoucherId =
                                selectedVoucherId === voucher.id
                                    ? null
                                    : voucher.id;
                            showVoucherModal = false;
                        "
                        class="flex w-full items-center justify-between rounded-xl border p-3.5 text-left disabled:cursor-not-allowed disabled:opacity-50"
                        :class="
                            selectedVoucherId === voucher.id
                                ? 'border-[#005CE6] bg-blue-50/50'
                                : 'border-gray-200 bg-white'
                        "
                    >
                        <div>
                            <p class="text-sm font-bold text-gray-900">
                                {{ voucher.code }}
                            </p>
                            <p class="mt-0.5 text-xs text-[#005CE6]">
                                Diskon
                                {{
                                    voucher.type === 'percent'
                                        ? `${Number(voucher.value)}%`
                                        : formatIdr(voucher.value)
                                }}
                            </p>
                            <p class="mt-0.5 text-[11px] text-gray-400">
                                Min. belanja {{ formatIdr(voucher.min_order) }}
                            </p>
                        </div>

                        <span
                            class="rounded-lg px-2.5 py-1 text-xs font-bold"
                            :class="
                                selectedVoucherId === voucher.id
                                    ? 'bg-[#005CE6] text-white'
                                    : 'border border-[#005CE6] text-[#005CE6]'
                            "
                        >
                            {{
                                selectedVoucherId === voucher.id
                                    ? 'Terpakai'
                                    : 'Pakai'
                            }}
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
