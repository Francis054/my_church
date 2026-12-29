<script setup>
defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    note: { type: String, default: '' },
});
</script>

<template>
    <div class="card stat-tile">
        <div class="datagrid-title">{{ label }}</div>
        <div class="stat-value">{{ value }}</div>
        <div v-if="note" class="stat-note">{{ note }}</div>
    </div>
</template>
