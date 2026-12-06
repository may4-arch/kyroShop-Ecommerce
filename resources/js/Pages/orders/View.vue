<script setup>
import { formatIdr } from '@/utils/currency';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    order: {
        type: Object,
        required: true,
    },
});

const statusLabels = {
    pending: 'Pending',
    process: 'Dikemas',
    await: 'Menunggu Driver',
    shipped: 'Dikirim',
    cancelled: 'Dibatalkan Toko',
    completed: 'Diterima',
};

const formatDate = (value) => (value ? String(value).slice(0, 10) : '-');
const payment = props.order.payments?.[0] ?? null;
</script>

<template>
    <div class="min-h-screen bg-gray-50 text-gray-800">
        <Head :title="`Detail Pesanan ${order.order_code}`" />

        <header class="border-b border-gray-200 bg-white">
            <div
                class="mx-auto flex max-w-4xl items-center justify-between px-4 py-2 sm:px-6"
            >
                <Link :href="route('beranda')" class="shrink-0">
                    <img
                        src="/images/LOGO_KYROPEDIA_nobg.png"
                        alt="kyroPedia"
                        class="h-14 w-auto object-contain sm:h-16"
                    />
                </Link>

                <Link
                    :href="route('orders.index')"
                    class="text-xs font-semibold text-[#005CE6] sm:text-sm"
                >
                    ← Kembali ke Pesanan
                </Link>
            </div>
        </header>

        <main class="mx-auto max-w-4xl space-y-4 px-4 py-7 sm:px-6">
            <section class="rounded-xl border border-gray-200 bg-white p-5">
                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3"
                >
                    <div>
                        <p class="text-xs text-gray-500">Kode Pesanan</p>
                        <h1 class="text-base font-bold text-gray-900">
                            {{ order.order_code }}
                        </h1>
                    </div>
                    <div class="flex items-center gap-2">
                        <Link
                            v-if="order.payment_status === 'paid'"
                            :href="route('orders.invoice', order.id)"
                            class="rounded-lg border border-[#005CE6] bg-white px-3 py-1 text-xs font-bold text-[#005CE6] hover:bg-blue-50"
                        >
                            Lihat Invoice
                        </Link>
                        <span
                            class="rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-bold text-[#005CE6]"
                        >
                            {{ statusLabels[order.status] ?? order.status }}
                        </span>
                    </div>
                </div>

                <div
                    class="mt-4 grid grid-cols-1 gap-4 text-xs sm:grid-cols-2"
                >
                    <div class="space-y-1">
                        <p class="font-bold text-gray-900">Alamat Pengiriman</p>
                        <p>
                            {{ order.address?.recipient_name }} ·
                            {{ order.address?.phone }}
                        </p>
                        <p class="text-gray-600">
                            {{ order.address?.address }},
                            {{ order.address?.location?.city }},
                            {{ order.address?.location?.province }}
                            {{ order.address?.postal_code }}
                        </p>
                        <p class="text-gray-500">
                            Kurir: {{ order.shipping_method?.name ?? '-' }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <p class="font-bold text-gray-900">Info Transaksi</p>
                        <p class="text-gray-600">
                            Tanggal Checkout: {{ formatDate(order.created_at) }}
                        </p>
                        <p class="text-gray-600">
                            Metode Bayar:
                            <span class="font-semibold uppercase text-gray-900">
                                {{ payment?.payment_type ?? '-' }}
                            </span>
                        </p>
                        <p class="text-gray-600">
                            Status Pembayaran: {{ order.payment_status }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5">
                <h2 class="mb-3 text-sm font-bold text-gray-900">
                    Produk Dipesan
                </h2>

                <div class="divide-y divide-gray-100">
                    <div
                        v-for="item in order.items"
                        :key="item.id"
                        class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-100"
                            >
                                <img
                                    v-if="item.product?.image"
                                    :src="`/storage/${item.product.image}`"
                                    :alt="item.product?.name"
                                    class="h-full w-full object-cover"
                                />
                                <span
                                    v-else
                                    class="text-[10px] font-semibold text-gray-400"
                                >
                                    IMG
                                </span>
                            </div>
                            <div class="min-w-0">
                                <p
                                    class="truncate text-xs font-semibold text-gray-900 sm:text-sm"
                                >
                                    {{ item.product?.name ?? 'Produk' }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    {{ item.quantity }} x
                                    {{ formatIdr(item.price) }}
                                </p>
                            </div>
                        </div>

                        <p class="shrink-0 text-xs font-bold text-gray-900 sm:text-sm">
                            {{ formatIdr(item.price * item.quantity) }}
                        </p>
                    </div>
                </div>

                <div
                    class="mt-4 space-y-1.5 border-t border-gray-100 pt-4 text-xs text-gray-600"
                >
                    <div class="flex justify-between">
                        <span>Subtotal</span>
                        <span>{{ formatIdr(order.subtotal) }}</span>
                    </div>
                    <div
                        v-if="Number(order.discount) > 0"
                        class="flex justify-between text-emerald-600"
                    >
                        <span>
                            Hemat{{
                                order.voucher ? ` (${order.voucher.code})` : ''
                            }}
                        </span>
                        <span>-{{ formatIdr(order.discount) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Ongkir / Asuransi</span>
                        <span>{{ formatIdr(order.shipping_cost) }}</span>
                    </div>
                    <div
                        class="flex justify-between pt-1 text-sm font-bold text-gray-900"
                    >
                        <span>Total Belanja</span>
                        <span>{{ formatIdr(order.total) }}</span>
                    </div>
                </div>
            </section>
        </main>
    </div>
</template>
