<script setup>
import { ICONS } from '../lib/icons';

defineProps({ name: { type: String, required: true } });
</script>

<!-- Decorative by default: the button or link around it carries the name. -->
<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <path v-for="shape in ICONS[name]" :key="shape" :d="shape" />
    </svg>
</template>
