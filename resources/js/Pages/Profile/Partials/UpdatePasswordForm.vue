<script setup>
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header class="border-b border-gray-100 pb-4">
            <h2 class="text-base font-bold text-gray-900">
                Ubah Kata Sandi
            </h2>
            <p class="mt-0.5 text-xs text-gray-500">
                Pastikan akun Anda menggunakan kata sandi yang kuat agar tetap aman.
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-5 space-y-4">
            <div>
                <label
                    for="current_password"
                    class="block text-xs font-semibold text-gray-600"
                >
                    Kata Sandi Saat Ini
                </label>
                <input
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    type="password"
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi saat ini"
                    class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                />
                <InputError
                    :message="form.errors.current_password"
                    class="mt-1.5"
                />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label
                        for="password"
                        class="block text-xs font-semibold text-gray-600"
                    >
                        Kata Sandi Baru
                    </label>
                    <input
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                    />
                    <InputError :message="form.errors.password" class="mt-1.5" />
                </div>

                <div>
                    <label
                        for="password_confirmation"
                        class="block text-xs font-semibold text-gray-600"
                    >
                        Konfirmasi Kata Sandi Baru
                    </label>
                    <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        class="mt-1.5 block w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-[#005CE6] focus:outline-none focus:ring-1 focus:ring-[#005CE6]"
                    />
                    <InputError
                        :message="form.errors.password_confirmation"
                        class="mt-1.5"
                    />
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-[#005CE6] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#004CC2] focus:outline-none disabled:opacity-50 sm:text-sm"
                >
                    Perbarui Kata Sandi
                </button>

                <span
                    v-if="form.recentlySuccessful"
                    class="text-xs font-semibold text-[#005CE6]"
                >
                    Kata sandi diperbarui.
                </span>
            </div>
        </form>
    </section>
</template>
