<script setup>
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    order: {
        type: Object,
        required: true,
    },
});

const existingMap = new Map(
    (props.order.reviews ?? []).map((r) => [Number(r.id_product), r]),
);

const pendingItems = computed(() =>
    (props.order.items ?? []).filter(
        (item) => !existingMap.has(Number(item.product_id)),
    ),
);

const form = useForm({
    reviews: pendingItems.value.map((item) => ({
        id_product: item.product_id,
        rate: 5,
        description: '',
    })),
});

const showConfirmModal = ref(false);
const validationError = ref('');

const reviewIndexByProduct = (productId) =>
    form.reviews.findIndex(
        (r) => Number(r.id_product) === Number(productId),
    );

const requestSubmit = () => {
    validationError.value = '';

    if (
        form.reviews.some(
            (r) =>
                !r.rate ||
                Number(r.rate) < 1 ||
                !String(r.description ?? '').trim(),
        )
    ) {
        validationError.value =
            'Mohon isi rating bintang dan deskripsi ulasan untuk semua produk.';
        return;
    }

    showConfirmModal.value = true;
};

const confirmAndSubmit = () => {
    form.post(route('orders.reviews.store', props.order.id), {
        onFinish: () => {
            showConfirmModal.value = false;
        },
    });
};
</script>

<template>
    <div class="min-h-screen bg-gray-50 text-gray-800">
        <Head :title="`Beri Ulasan ${order.order_code}`" />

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

        <main class="mx-auto max-w-4xl px-4 py-7 sm:px-6">
            <div class="mb-5">
                <h1 class="text-xl font-bold text-gray-900 sm:text-2xl">
                    Beri Ulasan Produk
                </h1>
                <p class="mt-0.5 text-xs text-gray-500">
                    Pesanan {{ order.order_code }} · Ulasan bersifat permanen dan
                    tidak dapat diubah atau dihapus.
                </p>
            </div>

            <form @submit.prevent="requestSubmit" class="space-y-4">
                <div
                    v-for="item in order.items"
                    :key="item.id"
                    class="rounded-xl border border-gray-200 bg-white p-5"
                >
                    <div class="flex items-center gap-3 border-b border-gray-100 pb-3">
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
                            <p class="truncate text-sm font-bold text-gray-900">
                                {{ item.product?.name ?? 'Produk' }}
                            </p>
                            <p class="text-xs text-gray-500">
                                Qty dibeli: {{ item.quantity }}
                            </p>
                        </div>
                    </div>

                    <!-- Sudah pernah diulas (Read-only permanen) -->
                    <div
                        v-if="existingMap.has(Number(item.product_id))"
                        class="mt-3 space-y-1.5 text-xs"
                    >
                        <div class="flex items-center gap-1">
                            <span
                                v-for="star in 5"
                                :key="star"
                                class="text-base"
                                :class="
                                    star <=
                                    existingMap.get(Number(item.product_id)).rate
                                        ? 'text-amber-400'
                                        : 'text-gray-300'
                                "
                            >
                                ★
                            </span>
                            <span class="ms-2 font-semibold text-emerald-600">
                                Ulasan Terkirim (Permanen)
                            </span>
                        </div>
                        <p class="whitespace-pre-line text-gray-700">
                            {{
                                existingMap.get(Number(item.product_id))
                                    .description
                            }}
                        </p>
                    </div>

                    <!-- Form ulasan produk -->
                    <div
                        v-else-if="reviewIndexByProduct(item.product_id) !== -1"
                        class="mt-3 space-y-3"
                    >
                        <div>
                            <label class="block text-xs font-semibold text-gray-600">
                                Rating Bintang
                            </label>
                            <div class="mt-1 flex items-center gap-1">
                                <button
                                    v-for="star in 5"
                                    :key="star"
                                    type="button"
                                    @click="
                                        form.reviews[
                                            reviewIndexByProduct(item.product_id)
                                        ].rate = star
                                    "
                                    class="text-2xl leading-none focus:outline-none"
                                    :class="
                                        star <=
                                        form.reviews[
                                            reviewIndexByProduct(item.product_id)
                                        ].rate
                                            ? 'text-amber-400'
                                            : 'text-gray-300'
                                    "
                                >
                                    ★
                                </button>
                                <span class="ms-2 text-xs font-semibold text-gray-600">
                                    {{
                                        form.reviews[
                                            reviewIndexByProduct(item.product_id)
                                        ].rate
                                    }}/5
                                </span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600">
                                Ulasan Produk
                            </label>
                            <textarea
                                v-model="
                                    form.reviews[
                                        reviewIndexByProduct(item.product_id)
                                    ].description
                                "
                                rows="3"
                                required
                                maxlength="2000"
                                placeholder="Ceritakan pengalaman Anda menggunakan produk ini..."
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                            />
                        </div>
                    </div>
                </div>

                <InputError :message="form.errors.reviews" />
                <p
                    v-if="validationError"
                    class="rounded-lg bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-600"
                >
                    {{ validationError }}
                </p>

                <div
                    v-if="pendingItems.length > 0"
                    class="flex items-center justify-end gap-2 pt-2"
                >
                    <Link
                        :href="route('orders.index')"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-semibold text-gray-700"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-lg bg-[#005CE6] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#004CC2] focus:outline-none disabled:opacity-60"
                    >
                        Kirim Ulasan
                    </button>
                </div>
            </form>
        </main>

        <!-- SweetAlert-style Permanent Confirmation Dialog -->
        <div
            v-if="showConfirmModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 px-4"
        >
            <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-xl">
                <div
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-2xl font-bold text-amber-600"
                >
                    !
                </div>
                <h2 class="mt-4 text-base font-bold text-gray-900">
                    Kirim Ulasan Permanen?
                </h2>
                <p class="mt-2 text-xs leading-relaxed text-gray-600">
                    Data ulasan ini bersifat permanen, tidak dapat dihapus
                    maupun diubah. Yakin ingin memberikan ulasan?
                </p>

                <div class="mt-5 flex items-center justify-center gap-2.5">
                    <button
                        type="button"
                        :disabled="form.processing"
                        @click="showConfirmModal = false"
                        class="flex-1 rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-xs font-semibold text-gray-700"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="form.processing"
                        @click="confirmAndSubmit"
                        class="flex-1 rounded-xl bg-[#005CE6] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#004CC2] disabled:opacity-60"
                    >
                        {{ form.processing ? 'Mengirim...' : 'Ya, Kirim' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
