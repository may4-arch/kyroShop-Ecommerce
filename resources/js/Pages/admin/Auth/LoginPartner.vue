<script setup>
import InputError from '@/Components/InputError.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    email: '',
    password: '',
});

const submit = () => {
    form.post(route('partner.login.store'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10">
        <Head title="Login Partner" />

        <div
            class="w-full max-w-[400px] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"
        >
            <!-- Top Accent Bar -->
            <div class="h-1.5 w-full bg-[#0EA5E9]" />

            <div class="px-7 py-8">
                <div class="mb-6 border-b border-slate-100 pb-5">
                    <span
                        class="inline-block rounded-md bg-sky-50 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-[#0284C7]"
                    >
                        Admin Panel
                    </span>
                    <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                        Login Partner
                    </h1>
                    <p class="mt-1 text-xs text-slate-500">
                        Masuk menggunakan akun admin untuk mengelola toko.
                    </p>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label
                            for="email"
                            class="block text-xs font-semibold text-slate-700"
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
                            placeholder="admin@ecommerce.test"
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError class="mt-1.5" :message="form.errors.email" />
                    </div>

                    <div>
                        <label
                            for="password"
                            class="block text-xs font-semibold text-slate-700"
                        >
                            Kata Sandi
                        </label>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0EA5E9] focus:outline-none focus:ring-1 focus:ring-[#0EA5E9]"
                        />
                        <InputError class="mt-1.5" :message="form.errors.password" />
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full rounded-lg bg-[#0EA5E9] px-4 py-2.5 text-sm font-bold text-white focus:outline-none disabled:opacity-60"
                        >
                            Masuk
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
