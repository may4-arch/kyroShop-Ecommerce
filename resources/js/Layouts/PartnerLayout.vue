<script setup>
import { Link, router } from '@inertiajs/vue3';

defineProps({
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    active: {
        type: String,
        default: 'dashboard',
    },
});

const sidebarGroups = [
    {
        header: 'MasterData',
        children: [
            { key: 'categories', label: 'Categories', routeName: 'partner.categories.index' },
            { key: 'product', label: 'Product', routeName: 'partner.products.index' },
            { key: 'shipping', label: 'Shipping', routeName: 'partner.shipping.index' },
            { key: 'payment-methods', label: 'PaymentMethods', routeName: null },
            { key: 'location', label: 'Location', routeName: 'partner.locations.index' },
        ],
    },
    {
        header: 'SupportData',
        children: [
            { key: 'voucher', label: 'Voucher', routeName: 'partner.vouchers.index' },
            { key: 'product-vouchers', label: 'Product Voucher', routeName: 'partner.product-vouchers.index' },
            { key: 'add-stock', label: 'Add Stock', routeName: 'partner.add-stock.index' },
        ],
    },
    {
        header: 'Reports',
        children: [
            { key: 'sales-transactions', label: 'Sales Transactions', routeName: 'partner.sales-transactions.index' },
        ],
    },
];

const logout = () => {
    router.post(route('partner.logout'));
};
</script>

<template>
    <div class="flex min-h-screen bg-gray-100 text-gray-900">
        <!-- Sidebar -->
        <aside class="flex w-56 shrink-0 flex-col border-r border-gray-200 bg-white">
            <div class="border-b border-gray-200 px-5 py-4">
                <img
                    src="/images/LOGO_KYROPEDIA_nobg.png"
                    alt="kyroPedia"
                    class="mb-2 h-10 w-auto object-contain"
                />
                <p class="text-sm font-bold text-gray-900">Partner Center</p>
                <p class="text-[11px] text-gray-500">Admin E-Commerce</p>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4">
                <Link
                    :href="route('partner.dashboard')"
                    class="block rounded-md px-3 py-2 text-sm font-medium"
                    :class="
                        active === 'dashboard'
                            ? 'bg-sky-50 font-semibold text-[#0284C7]'
                            : 'text-gray-700'
                    "
                >
                    Dashboard
                </Link>

                <div
                    v-for="group in sidebarGroups"
                    :key="group.header"
                    class="mt-5"
                >
                    <p
                        class="mb-1.5 px-3 text-[11px] font-bold uppercase tracking-wider text-gray-400"
                    >
                        {{ group.header }}
                    </p>

                    <div class="space-y-0.5">
                        <template v-for="item in group.children" :key="item.key">
                            <Link
                                v-if="item.routeName"
                                :href="route(item.routeName)"
                                class="block rounded-md py-1.5 pl-5 pr-3 text-sm"
                                :class="
                                    active === item.key
                                        ? 'bg-sky-50 font-semibold text-[#0284C7]'
                                        : 'text-gray-700'
                                "
                            >
                                {{ item.label }}
                            </Link>
                            <span
                                v-else
                                class="block cursor-default rounded-md py-1.5 pl-5 pr-3 text-sm text-gray-400"
                            >
                                {{ item.label }}
                            </span>
                        </template>
                    </div>
                </div>
            </nav>

            <div class="border-t border-gray-200 px-4 py-3">
                <p class="truncate text-xs font-semibold text-gray-800">
                    {{ $page.props.auth?.user?.name }}
                </p>
                <p class="truncate text-[11px] text-gray-500">
                    {{ $page.props.auth?.user?.email }}
                </p>
            </div>
        </aside>

        <!-- Main Area -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="border-b border-gray-200 bg-white px-6 py-4">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h1 class="text-lg font-bold text-gray-900">
                            {{ title }}
                        </h1>
                        <p v-if="subtitle" class="text-xs text-gray-500">
                            {{ subtitle }}
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="logout"
                        class="rounded-md border border-gray-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-gray-700 focus:outline-none"
                    >
                        Keluar
                    </button>
                </div>
            </header>

            <main class="flex-1 p-6">
                <slot />
            </main>
        </div>
    </div>
</template>
