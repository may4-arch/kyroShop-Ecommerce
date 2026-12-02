<script setup>
import InputError from '@/Components/InputError.vue';
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    productVoucher: {
        type: Object,
        required: true,
    },
    products: {
        type: Array,
        default: () => [],
    },
    vouchers: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    id_product: String(props.productVoucher.id_product),
    id_voucher: String(props.productVoucher.id_voucher),
    qty_min: props.productVoucher.qty_min,
    qty_max: props.productVoucher.qty_max,
});

const selectedProduct = computed(() =>
    props.products.find((p) => String(p.id) === String(form.id_product)),
);

const selectedVoucher = computed(() =>
    props.vouchers.find((v) => String(v.id) === String(form.id_voucher)),
);

const computedTotalPrice = computed(() => {
    if (!selectedProduct.value) {
        return Number(props.productVoucher.total_price ?? 0);
    }

    const salesPrice = Number(selectedProduct.value.sales_price ?? 0);

    if (!selectedVoucher.value) {
        return salesPrice;
    }

    const value = Number(selectedVoucher.value.value ?? 0);
    const discount =
        selectedVoucher.value.type === 'percent'
            ? salesPrice * (value / 100)
            : value;

    return Math.max(0, salesPrice - discount);
});

const submit = () => {
    form.put(route('partner.product-vouchers.update', props.productVoucher.id));
};
</script>

<template>
    <PartnerLayout
        title="Edit Product Voucher"
        subtitle="Perbarui aturan voucher pada produk."
        active="product-vouchers"
    >
        <Head title="Edit Product Voucher" />

        <div class="max-w-2xl rounded-lg border border-slate-200 bg-white">
            <div
                class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Form Edit Product Voucher
                </h2>
                <Link
                    :href="route('partner.product-vouchers.index')"
                    class="text-xs font-semibold text-[#0284C7]"
                >
                    Kembali
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-4 p-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            for="id_product"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Pilih Produk
                        </label>
                        <select
                            id="id_product"
                            v-model="form.id_product"
                            required
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        >
                            <option value="" disabled>Pilih Produk</option>
                            <option
                                v-for="product in products"
                                :key="product.id"
                                :value="String(product.id)"
                            >
                                {{ product.name }} ({{ $formatIdr(product.sales_price) }})
                            </option>
                        </select>
                        <InputError
                            class="mt-1.5"
                            :message="form.errors.id_product"
                        />
                    </div>

                    <div>
                        <label
                            for="id_voucher"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Pilih Voucher
                        </label>
                        <select
                            id="id_voucher"
                            v-model="form.id_voucher"
                            required
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        >
                            <option value="" disabled>Pilih Voucher</option>
                            <option
                                v-for="voucher in vouchers"
                                :key="voucher.id"
                                :value="String(voucher.id)"
                            >
                                {{ voucher.code }} —
                                {{
                                    voucher.type === 'percent'
                                        ? `${Number(voucher.value)}%`
                                        : $formatIdr(voucher.value)
                                }}
                            </option>
                        </select>
                        <InputError
                            class="mt-1.5"
                            :message="form.errors.id_voucher"
                        />
                    </div>

                    <div>
                        <label
                            for="qty_min"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Minimal Qty
                        </label>
                        <input
                            id="qty_min"
                            v-model="form.qty_min"
                            type="number"
                            min="1"
                            step="1"
                            required
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError class="mt-1.5" :message="form.errors.qty_min" />
                    </div>

                    <div>
                        <label
                            for="qty_max"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Maksimal Qty
                        </label>
                        <input
                            id="qty_max"
                            v-model="form.qty_max"
                            type="number"
                            :min="form.qty_min || 1"
                            step="1"
                            required
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError class="mt-1.5" :message="form.errors.qty_max" />
                    </div>

                    <div class="sm:col-span-2">
                        <label
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Total Harga (Otomatis: Harga Jual - Voucher)
                        </label>
                        <div
                            class="mt-1.5 flex items-center justify-between rounded-md border border-[#0EA5E9] bg-sky-50 px-3.5 py-2.5"
                        >
                            <span class="text-xs text-slate-600">
                                {{
                                    selectedProduct
                                        ? $formatIdr(selectedProduct.sales_price)
                                        : 'Rp0.00'
                                }}
                                <template v-if="selectedVoucher">
                                    -
                                    {{
                                        selectedVoucher.type === 'percent'
                                            ? `${Number(selectedVoucher.value)}%`
                                            : $formatIdr(selectedVoucher.value)
                                    }}
                                </template>
                            </span>
                            <span class="text-sm font-bold text-slate-900">
                                {{ $formatIdr(computedTotalPrice) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div
                    class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4"
                >
                    <Link
                        :href="route('partner.product-vouchers.index')"
                        class="rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-md bg-[#0EA5E9] px-4 py-2 text-xs font-semibold text-white focus:outline-none disabled:opacity-60"
                    >
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </PartnerLayout>
</template>
