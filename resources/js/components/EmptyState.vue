<script setup>
import Icon from './Icon.vue';

defineProps({
    icon: { type: String, required: true },
    title: { type: String, required: true },
    text: { type: String, default: '' },
});
</script>

<template>
    <div class="empty">
        <div class="empty-icon"><Icon :name="icon" /></div>
        <p class="empty-title">{{ title }}</p>
        <p v-if="text" class="empty-subtitle">{{ text }}</p>
        <slot />
    </div>
</template>
