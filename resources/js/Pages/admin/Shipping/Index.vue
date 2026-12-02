<script setup>
import InputError from '@/Components/InputError.vue';
import PartnerLayout from '@/Layouts/PartnerLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    shippings: {
        type: Array,
        default: () => [],
    },
});

const showCreateModal = ref(false);

const form = useForm({
    name: '',
});

const openModal = () => {
    form.reset();
    form.clearErrors();
    showCreateModal.value = true;
};

const closeModal = () => {
    showCreateModal.value = false;
    form.reset();
    form.clearErrors();
};

const submitCreate = () => {
    form.post(route('partner.shipping.store'), {
        onSuccess: () => closeModal(),
    });
};

const deleteShipping = (id) => {
    if (!confirm('Hapus metode pengiriman ini?')) {
        return;
    }

    router.delete(route('partner.shipping.destroy', id));
};
</script>

<template>
    <PartnerLayout
        title="Shipping"
        subtitle="Kelola metode pengiriman toko."
        active="shipping"
    >
        <Head title="Shipping" />

        <div class="rounded-lg border border-slate-200 bg-white">
            <!-- Header Bar -->
            <div
                class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5"
            >
                <h2 class="text-sm font-bold text-slate-900">
                    Daftar Metode Pengiriman
                </h2>
                <button
                    type="button"
                    @click="openModal"
                    class="rounded-md bg-[#0EA5E9] px-3.5 py-2 text-xs font-semibold text-white focus:outline-none"
                >
                    + Tambah Shipping
                </button>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-600">
                        <tr>
                            <th class="w-16 px-5 py-3">No</th>
                            <th class="px-5 py-3">Nama Metode</th>
                            <th class="w-36 px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr v-if="shippings.length === 0">
                            <td
                                colspan="3"
                                class="px-5 py-8 text-center text-slate-500"
                            >
                                Belum ada metode pengiriman.
                            </td>
                        </tr>
                        <tr
                            v-for="(shipping, index) in shippings"
                            :key="shipping.id"
                        >
                            <td class="px-5 py-3 text-slate-500">
                                {{ index + 1 }}
                            </td>
                            <td class="px-5 py-3 font-medium text-slate-900">
                                {{ shipping.name }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <Link
                                        :href="route('partner.shipping.edit', shipping.id)"
                                        class="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        @click="deleteShipping(shipping.id)"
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
        </div>

        <!-- ModalCreate -->
        <div
            v-if="showCreateModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 px-4"
        >
            <div class="w-full max-w-md rounded-lg border border-slate-200 bg-white">
                <div
                    class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5"
                >
                    <h3 class="text-sm font-bold text-slate-900">
                        Tambah Metode Pengiriman
                    </h3>
                    <button
                        type="button"
                        @click="closeModal"
                        class="text-xs font-semibold text-slate-500 focus:outline-none"
                    >
                        Tutup
                    </button>
                </div>

                <form @submit.prevent="submitCreate" class="space-y-4 p-5">
                    <div>
                        <label
                            for="name"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Nama Metode
                        </label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            required
                            maxlength="100"
                            placeholder="Contoh: JNE Reguler, Kurir Toko"
                            class="mt-1.5 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError class="mt-1.5" :message="form.errors.name" />
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="closeModal"
                            class="rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 focus:outline-none"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-md bg-[#0EA5E9] px-4 py-2 text-xs font-semibold text-white focus:outline-none disabled:opacity-60"
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </PartnerLayout>
</template>
