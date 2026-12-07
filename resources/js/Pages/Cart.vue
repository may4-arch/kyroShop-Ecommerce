<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { formatIdr } from '@/utils/currency';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    cartItems: {
        type: Array,
        default: () => [],
    },
});

const searchQuery = ref('');
const selectedIds = ref(props.cartItems.map((item) => item.id));
const processingId = ref(null);

watch(
    () => props.cartItems,
    (items) => {
        const currentIds = new Set(items.map((item) => item.id));
        selectedIds.value = selectedIds.value.filter((id) => currentIds.has(id));
        if (selectedIds.value.length === 0 && items.length > 0) {
            selectedIds.value = items.map((item) => item.id);
        }
    },
);

const allSelected = computed({
    get: () =>
        props.cartItems.length > 0 &&
        selectedIds.value.length === props.cartItems.length,
    set: (checked) => {
        selectedIds.value = checked
            ? props.cartItems.map((item) => item.id)
            : [];
    },
});

const toggleItem = (id, checked) => {
    if (checked) {
        if (!selectedIds.value.includes(id)) {
            selectedIds.value.push(id);
        }
    } else {
        selectedIds.value = selectedIds.value.filter((itemId) => itemId !== id);
    }
};

const getActiveVoucher = (product) => {
    const list = product?.product_vouchers ?? [];
    if (!list.length) {
        return null;
    }

    return [...list].sort(
        (a, b) => Number(a.total_price) - Number(b.total_price),
    )[0];
};

const isPromoApplicable = (item) => {
    const promo = getActiveVoucher(item.product);
    if (!promo) {
        return false;
    }

    return (
        item.quantity >= Number(promo.qty_min ?? 1) &&
        item.quantity <= Number(promo.qty_max ?? Infinity)
    );
};

const getUnitFinalPrice = (item) => {
    const normal = Number(item.product?.sales_price ?? 0);
    if (isPromoApplicable(item)) {
        return Number(getActiveVoucher(item.product).total_price ?? normal);
    }

    return normal;
};

const selectedItems = computed(() =>
    props.cartItems.filter((item) => selectedIds.value.includes(item.id)),
);

const totalSelectedQuantity = computed(() =>
    selectedItems.value.reduce((sum, item) => sum + Number(item.quantity), 0),
);

const totalNormalPrice = computed(() =>
    selectedItems.value.reduce(
        (sum, item) =>
            sum + Number(item.product?.sales_price ?? 0) * Number(item.quantity),
        0,
    ),
);

const totalFinalPrice = computed(() =>
    selectedItems.value.reduce(
        (sum, item) => sum + getUnitFinalPrice(item) * Number(item.quantity),
        0,
    ),
);

const totalDiscount = computed(() =>
    Math.max(0, totalNormalPrice.value - totalFinalPrice.value),
);

const updateQuantity = (item, newQty) => {
    const maxStock = Math.max(1, Number(item.product?.stock ?? 1));
    const clamped = Math.min(Math.max(1, Number(newQty) || 1), maxStock);

    if (clamped === item.quantity) {
        return;
    }

    processingId.value = item.id;
    router.put(
        route('cart.update', item.id),
        { quantity: clamped },
        {
            preserveScroll: true,
            onFinish: () => {
                processingId.value = null;
            },
        },
    );
};

const removeItem = (item) => {
    processingId.value = item.id;
    router.delete(route('cart.destroy', item.id), {
        preserveScroll: true,
        onFinish: () => {
            processingId.value = null;
        },
    });
};

const submitSearch = () => {
    const q = searchQuery.value.trim();
    router.get(route('beranda'), q ? { search: q } : {});
};

const goToCheckout = () => {
    if (selectedIds.value.length === 0) {
        return;
    }

    router.get(route('checkout.index'), {
        cart_item_ids: selectedIds.value,
    });
};
</script>

<template>
    <div class="min-h-screen bg-gray-50 text-gray-800">
        <Head title="Keranjang" />

        <!-- Header Customer -->
        <header class="sticky top-0 z-20 border-b border-gray-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-2 sm:px-6">
                <div class="flex items-center gap-3 sm:gap-4">
                    <Link :href="route('beranda')" class="shrink-0">
                        <img
                            src="/images/LOGO_KYROPEDIA_nobg.png"
                            alt="kyroPedia"
                            class="h-16 w-auto object-contain sm:h-20"
                        />
                    </Link>

                    <form @submit.prevent="submitSearch" class="relative flex-1">
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400"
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
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                        </span>
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari kabel, lampu, panel, MCB..."
                            class="block w-full rounded-lg border border-gray-300 bg-white py-2 pl-10 pr-4 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                        />
                    </form>

                    <!-- Customer Actions -->
                    <div class="flex shrink-0 items-center gap-2">
                        <Link
                            :href="route('cart.index')"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-[#005CE6] bg-blue-50 px-3 py-2 text-xs font-bold text-[#005CE6] sm:text-sm"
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
                                <circle cx="8" cy="21" r="1" />
                                <circle cx="19" cy="21" r="1" />
                                <path
                                    d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"
                                />
                            </svg>
                            <span class="hidden sm:inline">Keranjang</span>
                            <span
                                v-if="$page.props.cartCount > 0"
                                class="rounded-full bg-[#005CE6] px-1.5 py-0.5 text-[10px] font-bold leading-none text-white"
                            >
                                {{ $page.props.cartCount }}
                            </span>
                        </Link>

                        <Link
                            :href="route('orders.index')"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:border-[#005CE6] hover:text-[#005CE6] sm:text-sm"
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
                                    d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"
                                />
                                <polyline points="14 2 14 8 20 8" />
                                <line x1="16" y1="13" x2="8" y2="13" />
                                <line x1="16" y1="17" x2="8" y2="17" />
                            </svg>
                            <span class="hidden sm:inline">Pesanan</span>
                        </Link>

                        <Dropdown align="right" width="48">
                            <template #trigger>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-2 rounded-lg bg-[#005CE6] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#004CC2] focus:outline-none sm:text-sm"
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
                                            d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"
                                        />
                                        <circle cx="12" cy="7" r="4" />
                                    </svg>
                                    <span class="max-w-[110px] truncate">
                                        {{ $page.props.auth?.user?.name ?? 'Profil' }}
                                    </span>
                                </button>
                            </template>

                            <template #content>
                                <DropdownLink :href="route('profile.edit')">
                                    Profil Saya
                                </DropdownLink>
                                <DropdownLink :href="route('addresses.index')">
                                    Lokasi Terdaftar
                                </DropdownLink>
                                <DropdownLink
                                    :href="route('logout')"
                                    method="post"
                                    as="button"
                                >
                                    Keluar
                                </DropdownLink>
                            </template>
                        </Dropdown>
                    </div>
                </div>

                <!-- Lokasi Toko -->
                <div class="mt-2 flex items-center justify-end">
                    <div class="inline-flex items-center gap-1 text-xs text-gray-600">
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="h-3.5 w-3.5 text-gray-500"
                        >
                            <path
                                d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"
                            />
                            <circle cx="12" cy="10" r="3" />
                        </svg>
                        <span>Lokasi Toko</span>
                        <span class="font-bold text-gray-800">Bogor</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Cart Content -->
        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <div class="mb-6 flex items-center justify-between">
                <h1 class="text-xl font-bold text-gray-900 sm:text-2xl">
                    Keranjang Belanja
                </h1>
                <Link
                    :href="route('beranda')"
                    class="text-xs font-semibold text-[#005CE6] sm:text-sm"
                >
                    ← Lanjut Belanja
                </Link>
            </div>

            <!-- Empty Cart -->
            <div
                v-if="cartItems.length === 0"
                class="rounded-xl border border-gray-200 bg-white py-16 text-center"
            >
                <p class="text-base font-bold text-gray-800">
                    Keranjang belanja Anda masih kosong
                </p>
                <p class="mt-1 text-xs text-gray-500">
                    Yuk cari kebutuhan alat listrik Anda di Beranda!
                </p>
                <Link
                    :href="route('beranda')"
                    class="mt-5 inline-block rounded-lg bg-[#005CE6] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#004CC2]"
                >
                    Mulai Belanja
                </Link>
            </div>

            <!-- Cart Items + Summary Grid -->
            <div v-else class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Left Column: Cart Item List -->
                <div class="space-y-3 lg:col-span-8">
                    <!-- Select All Bar -->
                    <div
                        class="flex items-center justify-between rounded-xl border border-gray-200 bg-white px-4 py-3.5"
                    >
                        <label class="inline-flex cursor-pointer items-center gap-3">
                            <Checkbox
                                name="select_all"
                                v-model:checked="allSelected"
                                class="text-[#005CE6] focus:ring-[#005CE6]"
                            />
                            <span class="text-sm font-semibold text-gray-800">
                                Pilih Semua ({{ cartItems.length }})
                            </span>
                        </label>
                    </div>

                    <!-- Item Cards -->
                    <div
                        v-for="item in cartItems"
                        :key="item.id"
                        class="rounded-xl border border-gray-200 bg-white p-4"
                    >
                        <div class="flex items-start gap-3.5">
                            <div class="pt-1">
                                <Checkbox
                                    :name="`item_${item.id}`"
                                    :checked="selectedIds.includes(item.id)"
                                    @update:checked="(val) => toggleItem(item.id, val)"
                                    class="text-[#005CE6] focus:ring-[#005CE6]"
                                />
                            </div>

                            <!-- Product Thumbnail -->
                            <Link
                                v-if="item.product"
                                :href="route('products.show', item.product.id)"
                                class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-100"
                            >
                                <img
                                    v-if="item.product.image"
                                    :src="`/storage/${item.product.image}`"
                                    :alt="item.product.name"
                                    class="h-full w-full object-cover"
                                />
                                <span
                                    v-else
                                    class="px-1.5 text-center text-[10px] font-semibold text-gray-500"
                                >
                                    {{ item.product.category?.name ?? 'Produk' }}
                                </span>
                            </Link>

                            <!-- Product Info & Price -->
                            <div class="min-w-0 flex-1">
                                <span class="text-[11px] font-medium text-gray-400">
                                    {{ item.product?.category?.name ?? 'Produk' }}
                                </span>

                                <Link
                                    v-if="item.product"
                                    :href="route('products.show', item.product.id)"
                                    class="mt-0.5 block text-sm font-semibold text-gray-900 hover:text-[#005CE6]"
                                >
                                    {{ item.product.name }}
                                </Link>

                                <p class="mt-0.5 text-xs text-gray-500">
                                    Stok tersedia:
                                    <strong class="text-gray-700">
                                        {{ item.product?.stock ?? 0 }}
                                    </strong>
                                </p>

                                <!-- Unit Price -->
                                <div class="mt-2">
                                    <template v-if="isPromoApplicable(item)">
                                        <span class="text-sm font-bold text-rose-600">
                                            {{ formatIdr(getUnitFinalPrice(item)) }}
                                        </span>
                                        <span
                                            class="ms-2 text-xs text-gray-400 line-through"
                                        >
                                            {{ formatIdr(item.product?.sales_price ?? 0) }}
                                        </span>
                                        <span
                                            v-if="getActiveVoucher(item.product)?.voucher"
                                            class="ms-2 rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold text-rose-600"
                                        >
                                            {{
                                                getActiveVoucher(item.product)
                                                    .voucher.code
                                            }}
                                        </span>
                                    </template>

                                    <template v-else>
                                        <span class="text-sm font-bold text-gray-900">
                                            {{ formatIdr(item.product?.sales_price ?? 0) }}
                                        </span>
                                        <p
                                            v-if="getActiveVoucher(item.product)"
                                            class="mt-0.5 text-[11px] font-medium text-orange-600"
                                        >
                                            Promo
                                            {{
                                                formatIdr(
                                                    getActiveVoucher(item.product)
                                                        .total_price,
                                                )
                                            }}
                                            berlaku untuk beli
                                            {{ getActiveVoucher(item.product).qty_min }}–{{
                                                getActiveVoucher(item.product).qty_max
                                            }}
                                            buah
                                        </p>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Controls: Delete + Quantity Stepper -->
                        <div
                            class="mt-4 flex items-center justify-end gap-4 border-t border-gray-100 pt-3"
                        >
                            <button
                                type="button"
                                :disabled="processingId === item.id"
                                @click="removeItem(item)"
                                aria-label="Hapus dari keranjang"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-gray-400 hover:text-rose-600 focus:outline-none disabled:opacity-50"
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
                                    <polyline points="3 6 5 6 21 6" />
                                    <path
                                        d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"
                                    />
                                </svg>
                                <span>Hapus</span>
                            </button>

                            <div
                                class="inline-flex items-center rounded-lg border border-gray-300"
                            >
                                <button
                                    type="button"
                                    :disabled="
                                        item.quantity <= 1 ||
                                        processingId === item.id
                                    "
                                    @click="updateQuantity(item, item.quantity - 1)"
                                    class="px-3 py-1 text-sm font-bold text-gray-600 focus:outline-none disabled:text-gray-300"
                                >
                                    −
                                </button>
                                <input
                                    :value="item.quantity"
                                    type="number"
                                    min="1"
                                    :max="Math.max(1, item.product?.stock ?? 1)"
                                    :disabled="processingId === item.id"
                                    @change="
                                        updateQuantity(
                                            item,
                                            $event.target.value,
                                        )
                                    "
                                    class="w-12 border-0 p-0 text-center text-sm font-semibold text-gray-900 focus:ring-0"
                                />
                                <button
                                    type="button"
                                    :disabled="
                                        item.quantity >=
                                            (item.product?.stock ?? 1) ||
                                        processingId === item.id
                                    "
                                    @click="updateQuantity(item, item.quantity + 1)"
                                    class="px-3 py-1 text-sm font-bold text-[#005CE6] focus:outline-none disabled:text-gray-300"
                                >
                                    +
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Ringkasan Belanja -->
                <div class="lg:col-span-4">
                    <div
                        class="rounded-xl border border-gray-200 bg-white p-5 lg:sticky lg:top-28"
                    >
                        <h2 class="text-base font-bold text-gray-900">
                            Ringkasan Belanja
                        </h2>

                        <div class="mt-4 space-y-2 border-b border-gray-100 pb-4 text-sm">
                            <div class="flex items-center justify-between text-gray-600">
                                <span>
                                    Total Harga ({{ totalSelectedQuantity }} barang)
                                </span>
                                <span>{{ formatIdr(totalNormalPrice) }}</span>
                            </div>

                            <div
                                v-if="totalDiscount > 0"
                                class="flex items-center justify-between text-rose-600"
                            >
                                <span>Total Diskon Barang</span>
                                <span>-{{ formatIdr(totalDiscount) }}</span>
                            </div>
                        </div>

                        <div class="mt-4 flex items-baseline justify-between">
                            <span class="text-sm font-bold text-gray-900">
                                Total
                            </span>
                            <span class="text-lg font-bold text-gray-900">
                                {{ formatIdr(totalFinalPrice) }}
                            </span>
                        </div>

                        <!-- Checkout Button -->
                        <button
                            type="button"
                            :disabled="selectedItems.length === 0"
                            @click="goToCheckout"
                            class="mt-5 flex w-full items-center justify-center rounded-lg bg-[#005CE6] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#004CC2] focus:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Checkout ({{ totalSelectedQuantity }})
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
