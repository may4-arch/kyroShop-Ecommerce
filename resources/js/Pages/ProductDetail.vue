<script setup>
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { formatIdr } from '@/utils/currency';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
    product: {
        type: Object,
        required: true,
    },
    reviews: {
        type: Array,
        default: () => [],
    },
    storePhone: {
        type: String,
        default: '',
    },
});

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));

const searchQuery = ref('');
const quantity = ref(1);
const isAddingToCart = ref(false);
const isDescriptionExpanded = ref(false);

const maxStock = computed(() => Math.max(1, Number(props.product.stock ?? 0)));

const activePromo = computed(() => {
    const list = props.product.product_vouchers ?? [];
    if (!list.length) {
        return null;
    }

    return [...list].sort(
        (a, b) => Number(a.total_price) - Number(b.total_price),
    )[0];
});

const discountBadge = computed(() => {
    if (!activePromo.value) {
        return '';
    }

    if (activePromo.value.voucher?.type === 'percent') {
        return `${Number(activePromo.value.voucher.value)}%`;
    }

    const salesPrice = Number(props.product.sales_price ?? 0);
    const totalPrice = Number(activePromo.value.total_price ?? 0);
    if (salesPrice > 0 && totalPrice < salesPrice) {
        const pct = Math.round(((salesPrice - totalPrice) / salesPrice) * 100);
        return pct > 0 ? `${pct}%` : 'PROMO';
    }

    return 'PROMO';
});

const promoRemainingLabel = computed(() => {
    const endDateRaw = activePromo.value?.voucher?.end_date;
    if (!endDateRaw) {
        return activePromo.value?.voucher?.code ?? 'Promo';
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const endDate = new Date(String(endDateRaw).slice(0, 10) + 'T00:00:00');
    const diffDays = Math.ceil((endDate - today) / (1000 * 60 * 60 * 24));

    if (diffDays > 0) {
        return `${diffDays} hari`;
    }

    return activePromo.value?.voucher?.code ?? 'Promo';
});

const unitNormalPrice = computed(() => Number(props.product.sales_price ?? 0));

const unitFinalPrice = computed(() => {
    if (!activePromo.value) {
        return unitNormalPrice.value;
    }

    return Number(activePromo.value.total_price ?? unitNormalPrice.value);
});

const normalSubtotal = computed(() => unitNormalPrice.value * quantity.value);
const finalSubtotal = computed(() => unitFinalPrice.value * quantity.value);

const descriptionText = computed(() => {
    const desc = (props.product.description ?? '').trim();
    return desc || `${props.product.name} tersedia dalam kondisi baru dan siap dikirim dari toko kami di Bogor.`;
});

const hasLongDescription = computed(() => descriptionText.value.length > 220);

const displayedDescription = computed(() => {
    if (!hasLongDescription.value || isDescriptionExpanded.value) {
        return descriptionText.value;
    }

    return descriptionText.value.slice(0, 220).trimEnd() + '...';
});

const decreaseQty = () => {
    if (quantity.value > 1) {
        quantity.value -= 1;
    }
};

const increaseQty = () => {
    if (quantity.value < maxStock.value) {
        quantity.value += 1;
    }
};

const onQtyInput = (event) => {
    const parsed = parseInt(event.target.value, 10);
    if (Number.isNaN(parsed) || parsed < 1) {
        quantity.value = 1;
        return;
    }

    quantity.value = Math.min(parsed, maxStock.value);
};

const submitSearch = () => {
    const q = searchQuery.value.trim();
    const targetRoute = isAuthenticated.value ? 'beranda' : 'welcome';
    router.get(route(targetRoute), q ? { search: q } : {});
};

const handleAddToCart = () => {
    if (!isAuthenticated.value) {
        router.visit(route('login'));
        return;
    }

    isAddingToCart.value = true;
    router.post(
        route('cart.store'),
        {
            product_id: props.product.id,
            quantity: quantity.value,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                isAddingToCart.value = false;
            },
        },
    );
};

const handleCheckout = () => {
    if (!isAuthenticated.value) {
        router.visit(route('login'));
        return;
    }

    router.get(route('checkout.index'), {
        product_id: props.product.id,
        quantity: quantity.value,
    });
};

const shareCopied = ref(false);

const normalizeWhatsappPhone = (raw) => {
    const digits = String(raw ?? '').replace(/\D+/g, '');
    if (!digits) {
        return '';
    }
    return digits.startsWith('0') ? `62${digits.slice(1)}` : digits;
};

const handleChat = () => {
    if (!isAuthenticated.value) {
        router.visit(route('login'));
        return;
    }

    const waPhone = normalizeWhatsappPhone(props.storePhone);
    if (!waPhone) {
        return;
    }

    const text = encodeURIComponent(
        `Halo kak, saya mau tanya produk ${props.product.name}`,
    );
    window.open(`https://wa.me/${waPhone}?text=${text}`, '_blank', 'noopener');
};

const handleShare = async () => {
    if (!isAuthenticated.value) {
        router.visit(route('login'));
        return;
    }

    const url = window.location.href;
    if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(url);
    } else {
        const input = document.createElement('input');
        input.value = url;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
    }

    shareCopied.value = true;
    setTimeout(() => {
        shareCopied.value = false;
    }, 2000);
};
</script>

<template>
    <div class="min-h-screen bg-white text-gray-800">
        <Head :title="product.name" />

        <!-- Header (Konsisten dengan Welcome.vue) -->
        <header class="sticky top-0 z-20 border-b border-gray-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-2 sm:px-6">
                <div class="flex items-center gap-3 sm:gap-4">
                    <Link
                        :href="isAuthenticated ? route('beranda') : '/'"
                        class="shrink-0"
                    >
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

                    <!-- Authenticated Customer Header Buttons -->
                    <div
                        v-if="isAuthenticated"
                        class="flex shrink-0 items-center gap-2"
                    >
                        <Link
                            :href="route('cart.index')"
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

                    <!-- Guest Header Buttons -->
                    <div
                        v-else-if="canLogin"
                        class="flex shrink-0 items-center gap-2.5"
                    >
                        <Link
                            :href="route('login')"
                            class="rounded-lg border border-[#005CE6] bg-white px-4 py-2 text-sm font-bold text-[#005CE6] hover:bg-blue-50"
                        >
                            Masuk
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="rounded-lg bg-[#005CE6] px-4 py-2 text-sm font-bold text-white hover:bg-[#004CC2]"
                        >
                            Daftar
                        </Link>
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

        <!-- Main Product Detail Layout (Tanpa Breadcrumb) -->
        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
                <!-- Left Column: Main Image + Single Active Thumbnail -->
                <div class="lg:col-span-4">
                    <div
                        class="relative flex aspect-square items-center justify-center overflow-hidden rounded-xl border border-gray-200 bg-gray-100"
                    >
                        <img
                            v-if="product.image"
                            :src="`/storage/${product.image}`"
                            :alt="product.name"
                            class="h-full w-full object-cover"
                        />
                        <span
                            v-else
                            class="rounded-full bg-white px-4 py-1.5 text-xs font-semibold text-gray-500"
                        >
                            {{ product.category?.name ?? 'Produk' }}
                        </span>
                    </div>

                    <!-- Single Active Thumbnail Preview -->
                    <div class="mt-3 flex items-center gap-2">
                        <div
                            class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-lg border-2 border-[#005CE6] bg-gray-100"
                        >
                            <img
                                v-if="product.image"
                                :src="`/storage/${product.image}`"
                                :alt="product.name"
                                class="h-full w-full object-cover"
                            />
                            <span
                                v-else
                                class="px-1 text-center text-[10px] font-semibold text-gray-500"
                            >
                                {{ product.category?.name ?? 'IMG' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Center Column: Title, Rating, Price, Detail Produk Tab -->
                <div class="lg:col-span-5">
                    <h1 class="text-lg font-bold leading-snug text-gray-900 sm:text-xl">
                        {{ product.name }}
                    </h1>

                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-gray-600">
                        <span>
                            Terjual
                            <strong class="font-semibold text-gray-800">
                                {{ Number(product.sold_count ?? 0) }}
                            </strong>
                        </span>
                        <span>·</span>
                        <span class="inline-flex items-center gap-1">
                            <span class="text-base leading-none text-amber-400">★</span>
                            <strong class="font-semibold text-gray-800">
                                {{ Number(product.reviews_avg_rate ?? 0).toFixed(1) }}
                            </strong>
                            <span class="text-gray-400">
                                ({{ Number(product.reviews_count ?? 0) }} rating)
                            </span>
                        </span>
                    </div>

                    <!-- Price Block -->
                    <div class="mt-4">
                        <template v-if="activePromo">
                            <p class="text-2xl font-bold text-rose-600 sm:text-3xl">
                                {{ formatIdr(activePromo.total_price) }}
                            </p>
                            <div class="mt-1.5 flex items-center gap-2">
                                <span
                                    class="rounded bg-rose-100 px-1.5 py-0.5 text-xs font-bold text-rose-600"
                                >
                                    {{ discountBadge }}
                                </span>
                                <span class="text-sm text-gray-400 line-through">
                                    {{ formatIdr(product.sales_price) }}
                                </span>
                            </div>
                        </template>

                        <template v-else>
                            <p class="text-2xl font-bold text-gray-900 sm:text-3xl">
                                {{ formatIdr(product.sales_price) }}
                            </p>
                        </template>
                    </div>

                    <!-- Single Tab: Detail Produk (Tanpa Info Penting) -->
                    <div class="mt-6 border-b border-gray-200">
                        <span
                            class="inline-block border-b-2 border-[#005CE6] px-2 pb-2.5 text-sm font-bold text-[#005CE6]"
                        >
                            Detail Produk
                        </span>
                    </div>

                    <!-- Product Specifications -->
                    <dl class="mt-4 space-y-1.5 text-sm text-gray-600">
                        <div class="flex gap-1.5">
                            <dt class="text-gray-500">Kondisi:</dt>
                            <dd class="font-medium text-gray-900">Baru</dd>
                        </div>
                        <div class="flex gap-1.5">
                            <dt class="text-gray-500">Min. Beli:</dt>
                            <dd class="font-medium text-gray-900">1 Buah</dd>
                        </div>
                        <div class="flex gap-1.5">
                            <dt class="text-gray-500">Kategori:</dt>
                            <dd class="font-bold text-[#005CE6]">
                                {{ product.category?.name ?? 'Produk Listrik' }}
                            </dd>
                        </div>
                        <div v-if="activePromo?.voucher" class="flex gap-1.5">
                            <dt class="text-gray-500">Voucher:</dt>
                            <dd class="font-semibold text-rose-600">
                                {{ activePromo.voucher.code }} (Qty
                                {{
                                    activePromo.qty_min === activePromo.qty_max
                                        ? activePromo.qty_min
                                        : `${activePromo.qty_min}-${activePromo.qty_max}`
                                }})
                            </dd>
                        </div>
                    </dl>

                    <!-- Description -->
                    <div class="mt-5 border-t border-gray-100 pt-4">
                        <p class="whitespace-pre-line text-sm leading-relaxed text-gray-700">
                            {{ displayedDescription }}
                        </p>

                        <button
                            v-if="hasLongDescription"
                            type="button"
                            @click="isDescriptionExpanded = !isDescriptionExpanded"
                            class="mt-2 text-xs font-bold text-[#005CE6] focus:outline-none"
                        >
                            {{
                                isDescriptionExpanded
                                    ? 'Lihat Lebih Sedikit'
                                    : 'Lihat Selengkapnya'
                            }}
                        </button>
                    </div>
                </div>

                <!-- Right Column: Promo Banner + Purchase Action Card -->
                <div class="lg:col-span-3">
                    <div class="space-y-3 lg:sticky lg:top-28">
                        <!-- Promo Banner (Jika ada ProductVoucher) -->
                        <div
                            v-if="activePromo"
                            class="flex items-center justify-between rounded-xl bg-gradient-to-r from-[#005CE6] to-[#3B82F6] px-4 py-3 text-white"
                        >
                            <div>
                                <p class="text-xs font-bold">Spesial Diskon</p>
                                <p
                                    v-if="activePromo.voucher?.code"
                                    class="text-[11px] text-blue-100"
                                >
                                    Kode: {{ activePromo.voucher.code }}
                                </p>
                            </div>

                            <div class="text-right">
                                <p class="text-[10px] text-blue-100">
                                    Berakhir dalam
                                </p>
                                <span
                                    class="mt-0.5 inline-block rounded-full bg-white px-2.5 py-0.5 text-[11px] font-bold text-[#005CE6]"
                                >
                                    {{ promoRemainingLabel }}
                                </span>
                            </div>
                        </div>

                        <!-- Purchase Card -->
                        <div class="rounded-xl border border-gray-200 bg-white p-4">
                            <h2 class="text-sm font-bold text-gray-900">
                                Atur jumlah dan catatan
                            </h2>

                            <!-- Quantity Selector + Stok Total -->
                            <div class="mt-4 flex items-center gap-3">
                                <div
                                    class="inline-flex items-center rounded-lg border border-gray-300"
                                >
                                    <button
                                        type="button"
                                        @click="decreaseQty"
                                        :disabled="quantity <= 1"
                                        class="px-3 py-1.5 text-sm font-bold text-gray-600 focus:outline-none disabled:text-gray-300"
                                    >
                                        −
                                    </button>
                                    <input
                                        :value="quantity"
                                        type="number"
                                        min="1"
                                        :max="maxStock"
                                        @change="onQtyInput"
                                        class="w-12 border-0 p-0 text-center text-sm font-semibold text-gray-900 focus:ring-0"
                                    />
                                    <button
                                        type="button"
                                        @click="increaseQty"
                                        :disabled="quantity >= maxStock"
                                        class="px-3 py-1.5 text-sm font-bold text-[#005CE6] focus:outline-none disabled:text-gray-300"
                                    >
                                        +
                                    </button>
                                </div>

                                <p class="text-xs text-gray-600">
                                    Stok Total:
                                    <strong class="font-bold text-gray-900">
                                        {{ product.stock }}
                                    </strong>
                                </p>
                            </div>

                            <!-- Subtotal -->
                            <div class="mt-5">
                                <div
                                    v-if="activePromo"
                                    class="text-right text-xs text-gray-400 line-through"
                                >
                                    {{ formatIdr(normalSubtotal) }}
                                </div>
                                <div class="mt-0.5 flex items-baseline justify-between">
                                    <span class="text-xs text-gray-500">
                                        Subtotal
                                    </span>
                                    <span class="text-lg font-bold text-gray-900">
                                        {{ formatIdr(finalSubtotal) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Success Flash Banner -->
                            <div
                                v-if="$page.props.flash?.success"
                                class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-xs text-[#005CE6]"
                            >
                                <p class="font-semibold">
                                    {{ $page.props.flash.success }}
                                </p>
                                <Link
                                    :href="route('cart.index')"
                                    class="mt-1 inline-block font-bold underline"
                                >
                                    Lihat Keranjang →
                                </Link>
                            </div>

                            <!-- 2 Main Buttons: + Keranjang & Checkout -->
                            <div class="mt-4 space-y-2.5">
                                <button
                                    type="button"
                                    :disabled="
                                        isAddingToCart || product.stock <= 0
                                    "
                                    @click="handleAddToCart"
                                    class="flex w-full items-center justify-center rounded-lg bg-[#005CE6] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#004CC2] focus:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {{
                                        product.stock <= 0
                                            ? 'Stok Habis'
                                            : isAddingToCart
                                              ? 'Menambahkan...'
                                              : '+ Keranjang'
                                    }}
                                </button>

                                <button
                                    type="button"
                                    :disabled="product.stock <= 0"
                                    @click="handleCheckout"
                                    class="flex w-full items-center justify-center rounded-lg border border-[#005CE6] bg-white px-4 py-2.5 text-sm font-bold text-[#005CE6] hover:bg-blue-50 focus:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    Checkout
                                </button>
                            </div>

                            <!-- Bottom Action Row (Chat & Share, Tanpa Wishlist) -->
                            <div
                                class="mt-4 grid grid-cols-2 divide-x divide-gray-200 border-t border-gray-100 pt-3 text-xs font-semibold text-gray-700"
                            >
                                <button
                                    type="button"
                                    @click="handleChat"
                                    class="flex items-center justify-center gap-1.5 py-1 focus:outline-none"
                                >
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="h-3.5 w-3.5"
                                    >
                                        <path
                                            d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"
                                        />
                                    </svg>
                                    <span>Chat</span>
                                </button>

                                <button
                                    type="button"
                                    @click="handleShare"
                                    class="flex items-center justify-center gap-1.5 py-1 focus:outline-none"
                                >
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="h-3.5 w-3.5"
                                    >
                                        <circle cx="18" cy="5" r="3" />
                                        <circle cx="6" cy="12" r="3" />
                                        <circle cx="18" cy="19" r="3" />
                                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49" />
                                        <line x1="15.41" y1="6.51" x2="8.59" y2="10.49" />
                                    </svg>
                                    <span>{{ shareCopied ? 'Tersalin!' : 'Share' }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Penilaian Produk -->
            <div class="mt-10 border-t border-gray-200 pt-7">
                <h2 class="text-base font-bold text-gray-900">
                    Penilaian Produk ({{ reviews.length }})
                </h2>

                <div
                    v-if="reviews.length === 0"
                    class="mt-4 rounded-xl border border-gray-200 bg-gray-50 py-8 text-center text-xs text-gray-500"
                >
                    Belum ada ulasan untuk produk ini.
                </div>

                <div v-else class="mt-4 space-y-3">
                    <div
                        v-for="review in reviews"
                        :key="review.id"
                        class="rounded-xl border border-gray-200 bg-white p-4"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 text-xs">
                                <span class="font-bold text-gray-900">
                                    {{ review.user_name }}
                                </span>
                                <span class="text-gray-400">·</span>
                                <span class="text-gray-500">
                                    Qty terbeli: {{ review.quantity ?? 1 }}
                                </span>
                            </div>

                            <div class="flex items-center gap-0.5 text-base leading-none">
                                <span
                                    v-for="star in 5"
                                    :key="star"
                                    :class="
                                        star <= Number(review.rate)
                                            ? 'text-amber-400'
                                            : 'text-gray-300'
                                    "
                                >
                                    ★
                                </span>
                            </div>
                        </div>

                        <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-gray-700">
                            {{ review.description }}
                        </p>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
