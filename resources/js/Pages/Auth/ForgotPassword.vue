<script setup>
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-white px-4 py-10">
        <Head title="Lupa Kata Sandi" />

        <div class="w-full max-w-[400px]">
            <div class="mb-6 flex items-baseline justify-between">
                <h1 class="text-2xl font-bold tracking-tight text-gray-800">
                    Lupa Kata Sandi
                </h1>
                <Link
                    :href="route('login')"
                    class="text-sm font-semibold text-[#005CE6]"
                >
                    Masuk
                </Link>
            </div>

            <p class="mb-6 text-sm leading-relaxed text-gray-500">
                Masukkan alamat email yang terdaftar pada akun Anda. Kami akan
                mengirimkan tautan untuk mengatur ulang kata sandi Anda.
            </p>

            <div
                v-if="status"
                class="mb-4 rounded-lg bg-blue-50 px-3.5 py-2.5 text-sm font-medium text-[#005CE6]"
            >
                {{ status }}
            </div>

            <form @submit.prevent="submit" class="space-y-4">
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
                        autofocus
                        autocomplete="username"
                        placeholder="nama@email.com"
                        class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                    />
                    <InputError class="mt-1.5" :message="form.errors.email" />
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="mt-2 flex w-full items-center justify-center rounded-lg bg-[#005CE6] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#004CC2] focus:outline-none focus:ring-2 focus:ring-[#005CE6] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    Kirim Tautan Reset Kata Sandi
                </button>
            </form>
        </div>
    </div>
</template>
