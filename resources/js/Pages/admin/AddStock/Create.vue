<script setup>
import InputError from '@/Components/InputError.vue';
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    products: {
        type: Array,
        default: () => [],
    },
    selectedProductId: {
        type: String,
        default: '',
    },
});

const form = useForm({
    product_id: props.selectedProductId || '',
    quantity: '1',
});

const selectedProduct = computed(() => {
    return props.products.find(
        (product) => String(product.id) === String(form.product_id),
    );
});

const submit = () => {
    form.post(route('partner.add-stock.store'));
};
</script>

<template>
    <PartnerLayout
        title="Tambah Stok"
        subtitle="Tambahkan jumlah stok masuk untuk produk."
        active="add-stock"
    >
        <Head title="Tambah Stok" />

        <div class="max-w-lg rounded-lg border border-slate-200 bg-white">
            <div
                class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Form Tambah Stok
                </h2>
                <Link
                    :href="route('partner.add-stock.index')"
                    class="text-xs font-semibold text-[#0284C7]"
                >
                    Kembali
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-4 p-5">
                <div>
                    <label
                        for="product_id"
                        class="block text-xs font-semibold text-slate-700"
                    >
                        Produk
                    </label>
                    <select
                        id="product_id"
                        v-model="form.product_id"
                        required
                        class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    >
                        <option value="" disabled>Pilih Produk</option>
                        <option
                            v-for="product in products"
                            :key="product.id"
                            :value="String(product.id)"
                        >
                            {{ product.name }} (Stok: {{ product.stock }})
                        </option>
                    </select>
                    <InputError
                        class="mt-1.5"
                        :message="form.errors.product_id"
                    />
                </div>

                <div
                    v-if="selectedProduct"
                    class="rounded-md border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600"
                >
                    Stok saat ini:
                    <span class="font-bold text-slate-900">
                        {{ selectedProduct.stock }}
                    </span>
                </div>

                <div>
                    <label
                        for="quantity"
                        class="block text-xs font-semibold text-slate-700"
                    >
                        Jumlah Tambah Stok
                    </label>
                    <input
                        id="quantity"
                        v-model="form.quantity"
                        type="number"
                        min="1"
                        step="1"
                        required
                        class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                    />
                    <InputError class="mt-1.5" :message="form.errors.quantity" />
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <Link
                        :href="route('partner.add-stock.index')"
                        class="rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-md bg-[#0EA5E9] px-4 py-2 text-xs font-semibold text-white focus:outline-none disabled:opacity-60"
                    >
                        Simpan Stok
                    </button>
                </div>
            </form>
        </div>
    </PartnerLayout>
</template>
