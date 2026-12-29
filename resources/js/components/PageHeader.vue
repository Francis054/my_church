<script setup>
defineProps({
    title: { type: String, required: true },
    eyebrow: { type: String, default: '' },
});
</script>

<template>
    <div class="page-header">
        <div class="page-header-content">
            <div v-if="eyebrow" class="eyebrow">{{ eyebrow }}</div>
            <h1 class="page-title">{{ title }}</h1>
        </div>
        <slot />
    </div>
</template>
