<script setup>
import InputError from '@/Components/InputError.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
    phone: user.phone ?? '',
});
</script>

<template>
    <section>
        <header class="border-b border-gray-100 pb-4">
            <h2 class="text-base font-bold text-gray-900">
                Biodata Diri
            </h2>
            <p class="mt-0.5 text-xs text-gray-500">
                Perbarui nama lengkap, alamat email, dan nomor telepon akun Anda.
            </p>
        </header>

        <form
            @submit.prevent="form.patch(route('profile.update'))"
            class="mt-5 space-y-4"
        >
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label
                        for="name"
                        class="block text-xs font-semibold text-gray-600"
                    >
                        Nama Lengkap
                    </label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        required
                        autocomplete="name"
                        placeholder="Masukkan nama lengkap"
                        class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                    />
                    <InputError class="mt-1.5" :message="form.errors.name" />
                </div>

                <div>
                    <label
                        for="email"
                        class="block text-xs font-semibold text-gray-600"
                    >
                        Email
                    </label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        autocomplete="username"
                        placeholder="nama@email.com"
                        class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                    />
                    <InputError class="mt-1.5" :message="form.errors.email" />
                </div>

                <div>
                    <label
                        for="phone"
                        class="block text-xs font-semibold text-gray-600"
                    >
                        Nomor Telepon
                    </label>
                    <input
                        id="phone"
                        v-model="form.phone"
                        type="tel"
                        autocomplete="tel"
                        placeholder="081234567890"
                        class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                    />
                    <InputError class="mt-1.5" :message="form.errors.phone" />
                </div>
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="text-xs text-gray-700">
                    Alamat email Anda belum diverifikasi.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="font-semibold text-[#005CE6] underline focus:outline-none"
                    >
                        Klik di sini untuk mengirim ulang tautan verifikasi.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-[#005CE6]"
                >
                    Tautan verifikasi baru telah dikirim ke alamat email Anda.
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-[#005CE6] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#004CC2] focus:outline-none disabled:opacity-50 sm:text-sm"
                >
                    Simpan Perubahan
                </button>

                <span
                    v-if="form.recentlySuccessful"
                    class="text-xs font-semibold text-[#005CE6]"
                >
                    Tersimpan.
                </span>
            </div>
        </form>
    </section>
</template>
