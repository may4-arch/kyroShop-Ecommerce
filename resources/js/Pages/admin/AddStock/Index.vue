<script setup>
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    products: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', status: '' }),
    },
});

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

const applyFilters = () => {
    router.get(
        route('partner.add-stock.index'),
        {
            search: search.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    status.value = '';
    router.get(route('partner.add-stock.index'));
};

const stockBadge = (stock) => {
    if (stock <= 0) {
        return {
            label: 'Habis',
            cls: 'border-rose-200 bg-rose-50 text-rose-700',
        };
    }

    if (stock <= 10) {
        return {
            label: 'Menipis',
            cls: 'border-amber-200 bg-amber-50 text-amber-700',
        };
    }

    return {
        label: 'Tersedia',
        cls: 'border-sky-200 bg-sky-50 text-[#0284C7]',
    };
};
</script>

<template>
    <PartnerLayout
        title="Add Stock"
        subtitle="Pantau dan tambahkan stok produk."
        active="add-stock"
    >
        <Head title="Add Stock" />

        <div class="rounded-lg border border-slate-200 bg-white">
            <!-- Header & Filter Bar -->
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
                        placeholder="Cari nama produk..."
                        class="w-52 rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    />

                    <select
                        v-model="status"
                        @change="applyFilters"
                        class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-700 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    >
                        <option value="">Semua Status Stok</option>
                        <option value="empty">Stok Habis (0)</option>
                        <option value="low">Stok Menipis (1 - 10)</option>
                    </select>

                    <button
                        type="submit"
                        class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none"
                    >
                        Cari
                    </button>

                    <button
                        v-if="filters.search || filters.status"
                        type="button"
                        @click="resetFilters"
                        class="rounded-md px-2.5 py-1.5 text-xs font-semibold text-slate-500 focus:outline-none"
                    >
                        Reset
                    </button>
                </form>

                <Link
                    :href="route('partner.add-stock.create')"
                    class="inline-block shrink-0 rounded-md bg-[#0EA5E9] px-3.5 py-2 text-center text-xs font-semibold text-white"
                >
                    + Tambah Stok
                </Link>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-600">
                        <tr>
                            <th class="w-16 px-5 py-3">No</th>
                            <th class="px-5 py-3">Nama Produk</th>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="w-24 px-5 py-3">Stok</th>
                            <th class="w-28 px-5 py-3">Status</th>
                            <th class="w-44 px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr v-if="products.data.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-8 text-center text-slate-500"
                            >
                                Belum ada data produk.
                            </td>
                        </tr>
                        <tr
                            v-for="(product, index) in products.data"
                            :key="product.id"
                        >
                            <td class="px-5 py-3 text-slate-500">
                                {{ (products.from ?? 1) + index }}
                            </td>
                            <td class="px-5 py-3 font-medium text-slate-900">
                                {{ product.name }}
                            </td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ product.category?.name ?? '-' }}
                            </td>
                            <td class="px-5 py-3 font-bold text-slate-900">
                                {{ product.stock }}
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    class="inline-block rounded border px-2 py-0.5 text-[11px] font-semibold"
                                    :class="stockBadge(product.stock).cls"
                                >
                                    {{ stockBadge(product.stock).label }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <Link
                                        :href="
                                            route('partner.add-stock.create', {
                                                product_id: product.id,
                                            })
                                        "
                                        class="rounded border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-semibold text-[#0284C7]"
                                    >
                                        + Stok
                                    </Link>
                                    <Link
                                        :href="route('partner.add-stock.edit', product.id)"
                                        class="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700"
                                    >
                                        Edit
                                    </Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div
                v-if="products.links && products.links.length > 3"
                class="flex items-center justify-between border-t border-slate-200 px-5 py-3 text-xs text-slate-600"
            >
                <span>
                    Menampilkan {{ products.from }} - {{ products.to }} dari
                    {{ products.total }} produk
                </span>

                <div class="flex items-center gap-1">
                    <template v-for="(link, i) in products.links" :key="i">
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
