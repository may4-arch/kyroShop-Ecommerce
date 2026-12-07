<script setup>
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    products: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ search: '', category_id: '' }),
    },
});

const search = ref(props.filters.search ?? '');
const categoryId = ref(props.filters.category_id ?? '');

const applyFilters = () => {
    router.get(
        route('partner.products.index'),
        {
            search: search.value || undefined,
            category_id: categoryId.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    categoryId.value = '';
    router.get(route('partner.products.index'));
};

const deleteProduct = (id) => {
    if (!confirm('Hapus produk ini?')) {
        return;
    }

    router.delete(route('partner.products.destroy', id));
};
</script>

<template>
    <PartnerLayout
        title="Products"
        subtitle="Kelola daftar produk toko."
        active="product"
    >
        <Head title="Products" />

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
                        v-model="categoryId"
                        @change="applyFilters"
                        class="rounded-md border border-slate-300 bg-white py-1.5 pl-3 pr-8 text-xs text-slate-700 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    >
                        <option value="">Semua Kategori</option>
                        <option
                            v-for="cat in categories"
                            :key="cat.id"
                            :value="String(cat.id)"
                        >
                            {{ cat.name }}
                        </option>
                    </select>

                    <button
                        type="submit"
                        class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none"
                    >
                        Cari
                    </button>

                    <button
                        v-if="filters.search || filters.category_id"
                        type="button"
                        @click="resetFilters"
                        class="rounded-md px-2.5 py-1.5 text-xs font-semibold text-slate-500 focus:outline-none"
                    >
                        Reset
                    </button>
                </form>

                <Link
                    :href="route('partner.products.create')"
                    class="inline-block shrink-0 rounded-md bg-[#0EA5E9] px-3.5 py-2 text-center text-xs font-semibold text-white"
                >
                    + Tambah Produk
                </Link>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-600">
                        <tr>
                            <th class="w-14 px-5 py-3">No</th>
                            <th class="px-5 py-3">Produk</th>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3">Harga</th>
                            <th class="px-5 py-3">Harga Jual</th>
                            <th class="w-24 px-5 py-3">Stok</th>
                            <th class="w-36 px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr v-if="products.data.length === 0">
                            <td
                                colspan="7"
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
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <img
                                        v-if="product.image"
                                        :src="`/storage/${product.image}`"
                                        :alt="product.name"
                                        class="h-9 w-9 shrink-0 rounded border border-slate-200 object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded border border-slate-200 bg-slate-100 text-[10px] font-semibold text-slate-400"
                                    >
                                        IMG
                                    </div>
                                    <span class="font-medium text-slate-900">
                                        {{ product.name }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                {{ product.category?.name ?? '-' }}
                            </td>
                            <td class="px-5 py-3 text-slate-700">
                                {{ $formatIdr(product.price) }}
                            </td>
                            <td class="px-5 py-3 font-semibold text-slate-900">
                                {{ $formatIdr(product.sales_price) }}
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    class="inline-block rounded border px-2 py-0.5 text-[11px] font-semibold"
                                    :class="
                                        product.stock > 0
                                            ? 'border-sky-200 bg-sky-50 text-[#0284C7]'
                                            : 'border-rose-200 bg-rose-50 text-rose-700'
                                    "
                                >
                                    {{ product.stock }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <Link
                                        :href="route('partner.products.edit', product.id)"
                                        class="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        @click="deleteProduct(product.id)"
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
