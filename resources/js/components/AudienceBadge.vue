<script setup>
import Icon from './Icon.vue';

// Who can see an event or announcement.
defineProps({ isPublic: { type: Boolean, required: true } });
</script>

<template>
    <span v-if="isPublic" class="badge badge-mint"><Icon name="world" /> On the website</span>
    <span v-else class="badge"><Icon name="lock" /> Staff only</span>
</template>
