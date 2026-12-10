<script setup>
import InvoiceDocument from '@/Components/InvoiceDocument.vue';

defineProps({
    order: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <InvoiceDocument
        :order="order"
        :back-href="route('orders.show', order.id)"
        back-label="← Kembali ke Detail Pesanan"
    />
</template>
