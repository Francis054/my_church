<script setup>
import { toasts } from '../lib/toast';
import Icon from './Icon.vue';
</script>

<template>
    <div class="toast-stack" aria-live="polite">
        <div
            v-for="item in toasts"
            :key="item.id"
            class="alert alert-toast"
            :class="`alert-${item.kind}`"
            role="status"
        >
            <Icon :name="item.kind === 'success' ? 'circle-check' : 'alert-triangle'" />
            <p>{{ item.message }}</p>
        </div>
    </div>
</template>
