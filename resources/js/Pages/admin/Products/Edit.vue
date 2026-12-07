<script setup>
import InputError from '@/Components/InputError.vue';
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    _method: 'put',
    category_id: props.product.category_id,
    name: props.product.name,
    description: props.product.description ?? '',
    price: props.product.price,
    sales_price: props.product.sales_price ?? '',
    stock: props.product.stock,
    image: null,
});

const submit = () => {
    form.post(route('partner.products.update', props.product.id));
};
</script>

<template>
    <PartnerLayout
        title="Edit Produk"
        subtitle="Perbarui informasi produk."
        active="product"
    >
        <Head title="Edit Produk" />

        <div class="max-w-2xl rounded-lg border border-slate-200 bg-white">
            <div
                class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Form Edit Produk
                </h2>
                <Link
                    :href="route('partner.products.index')"
                    class="text-xs font-semibold text-[#0284C7]"
                >
                    Kembali
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-4 p-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label
                            for="name"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Nama Produk
                        </label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            required
                            maxlength="200"
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError class="mt-1.5" :message="form.errors.name" />
                    </div>

                    <div>
                        <label
                            for="category_id"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Kategori
                        </label>
                        <select
                            id="category_id"
                            v-model="form.category_id"
                            required
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        >
                            <option value="" disabled>Pilih Kategori</option>
                            <option
                                v-for="category in categories"
                                :key="category.id"
                                :value="category.id"
                            >
                                {{ category.name }}
                            </option>
                        </select>
                        <InputError
                            class="mt-1.5"
                            :message="form.errors.category_id"
                        />
                    </div>

                    <div>
                        <label
                            for="price"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Harga (Rp)
                        </label>
                        <input
                            id="price"
                            v-model="form.price"
                            type="number"
                            min="0"
                            step="0.01"
                            required
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError class="mt-1.5" :message="form.errors.price" />
                    </div>

                    <div>
                        <label
                            for="sales_price"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Harga Jual (Rp)
                        </label>
                        <input
                            id="sales_price"
                            v-model="form.sales_price"
                            type="number"
                            min="0"
                            step="0.01"
                            required
                            placeholder="0"
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError
                            class="mt-1.5"
                            :message="form.errors.sales_price"
                        />
                    </div>

                    <div>
                        <label
                            for="stock"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Stok
                        </label>
                        <input
                            id="stock"
                            v-model="form.stock"
                            type="number"
                            min="0"
                            step="1"
                            required
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError class="mt-1.5" :message="form.errors.stock" />
                    </div>

                    <div>
                        <label
                            for="image"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Ganti Gambar (Opsional, Maks. 7 MB)
                        </label>
                        <input
                            id="image"
                            type="file"
                            accept="image/*"
                            @change="form.image = $event.target.files[0] ?? null"
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-700"
                        />
                        <p
                            v-if="product.image"
                            class="mt-1 text-[11px] text-slate-500"
                        >
                            Gambar saat ini: {{ product.image }}
                        </p>
                        <InputError class="mt-1.5" :message="form.errors.image" />
                    </div>

                    <div class="sm:col-span-2">
                        <label
                            for="description"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Deskripsi (Opsional)
                        </label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="4"
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError
                            class="mt-1.5"
                            :message="form.errors.description"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <Link
                        :href="route('partner.products.index')"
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
