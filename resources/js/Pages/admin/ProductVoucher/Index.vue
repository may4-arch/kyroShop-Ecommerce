<script setup>
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    productVouchers: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '' }),
    },
});

const search = ref(props.filters.search ?? '');

const applyFilters = () => {
    router.get(
        route('partner.product-vouchers.index'),
        {
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    router.get(route('partner.product-vouchers.index'));
};

const deleteProductVoucher = (id) => {
    if (!confirm('Hapus aturan voucher produk ini?')) {
        return;
    }

    router.delete(route('partner.product-vouchers.destroy', id));
};
</script>

<template>
    <PartnerLayout
        title="Product Voucher"
        subtitle="Atur diskon voucher untuk produk tertentu."
        active="product-vouchers"
    >
        <Head title="Product Voucher" />

        <div class="rounded-lg border border-slate-200 bg-white">
            <!-- Header & Search Bar -->
            <div
                class="flex flex-col gap-3 border-b border-slate-200 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between"
            >
                <form
                    @submit.prevent="applyFilters"
                    class="flex flex-wrap items-center gap-2"
                >
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari nama produk atau kode voucher..."
                        class="w-64 rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    />

                    <button
                        type="submit"
                        class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none"
                    >
                        Cari
                    </button>

                    <button
                        v-if="filters.search"
                        type="button"
                        @click="resetFilters"
                        class="rounded-md px-2.5 py-1.5 text-xs font-semibold text-slate-500 focus:outline-none"
                    >
                        Reset
                    </button>
                </form>

                <Link
                    :href="route('partner.product-vouchers.create')"
                    class="inline-block shrink-0 rounded-md bg-[#0EA5E9] px-3.5 py-2 text-center text-xs font-semibold text-white"
                >
                    + Tambah Product Voucher
                </Link>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-600">
                        <tr>
                            <th class="w-14 px-5 py-3">No</th>
                            <th class="px-5 py-3">Produk</th>
                            <th class="px-5 py-3">Harga Jual</th>
                            <th class="px-5 py-3">Voucher</th>
                            <th class="px-5 py-3">Qty Min - Max</th>
                            <th class="px-5 py-3">Total Harga</th>
                            <th class="w-36 px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr v-if="productVouchers.data.length === 0">
                            <td
                                colspan="7"
                                class="px-5 py-8 text-center text-slate-500"
                            >
                                Belum ada data product voucher.
                            </td>
                        </tr>
                        <tr
                            v-for="(item, index) in productVouchers.data"
                            :key="item.id"
                        >
                            <td class="px-5 py-3 text-slate-500">
                                {{ (productVouchers.from ?? 1) + index }}
                            </td>
                            <td class="px-5 py-3 font-medium text-slate-900">
                                {{ item.product?.name ?? '-' }}
                            </td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ $formatIdr(item.product?.sales_price ?? 0) }}
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    class="inline-block rounded border border-sky-200 bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-[#0284C7]"
                                >
                                    {{ item.voucher?.code ?? '-' }}
                                    ({{
                                        item.voucher?.type === 'percent'
                                            ? `${Number(item.voucher?.value)}%`
                                            : $formatIdr(item.voucher?.value ?? 0)
                                    }})
                                </span>
                            </td>
                            <td class="px-5 py-3 text-slate-700">
                                {{ item.qty_min }} - {{ item.qty_max }}
                            </td>
                            <td class="px-5 py-3 font-bold text-slate-900">
                                {{ $formatIdr(item.total_price) }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <Link
                                        :href="route('partner.product-vouchers.edit', item.id)"
                                        class="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        @click="deleteProductVoucher(item.id)"
                                        class="rounded border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 focus:outline-none"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div
                v-if="productVouchers.links && productVouchers.links.length > 3"
                class="flex items-center justify-between border-t border-slate-200 px-5 py-3 text-xs text-slate-600"
            >
                <span>
                    Menampilkan {{ productVouchers.from }} -
                    {{ productVouchers.to }} dari
                    {{ productVouchers.total }} data
                </span>

                <div class="flex items-center gap-1">
                    <template
                        v-for="(link, i) in productVouchers.links"
                        :key="i"
                    >
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="rounded border px-2.5 py-1"
                            :class="
                                link.active
                                    ? 'border-[#0EA5E9] bg-[#0EA5E9] font-semibold text-white'
                                    : 'border-slate-300 bg-white text-slate-700'
                            "
                            v-html="link.label"
                        />
                        <span
                            v-else
                            class="rounded border border-slate-200 bg-slate-50 px-2.5 py-1 text-slate-400"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>
        </div>
    </PartnerLayout>
</template>
