<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    maxWidth: {
        type: String,
        default: 'md',
    },
    showLogo: {
        type: Boolean,
        default: true,
    },
});

const maxWidthClass = computed(() => {
    return {
        md: 'sm:max-w-md',
        lg: 'sm:max-w-lg',
        xl: 'sm:max-w-xl',
        '2xl': 'sm:max-w-2xl',
        '3xl': 'sm:max-w-3xl',
        '4xl': 'sm:max-w-4xl',
    }[props.maxWidth] ?? 'sm:max-w-md';
});
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center bg-gradient-to-br from-slate-50 via-white to-indigo-50/60 px-4 py-8 sm:justify-center sm:px-6"
    >
        <div v-if="showLogo">
            <Link href="/">
                <ApplicationLogo class="h-16 w-16 fill-current text-indigo-600" />
            </Link>
        </div>

        <div
            class="w-full overflow-hidden rounded-2xl border border-slate-200/80 bg-white px-6 py-8 shadow-xl shadow-slate-200/50 sm:px-8"
            :class="[maxWidthClass, { 'mt-6': showLogo }]"
        >
            <slot />
        </div>
    </div>
</template>
