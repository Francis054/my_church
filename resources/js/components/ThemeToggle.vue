<script setup>
import { toggleAppearance } from '../lib/theme';
import Icon from './Icon.vue';
</script>

<template>
    <button type="button" class="theme-toggle" aria-label="Switch between light and dark" @click="toggleAppearance">
        <Icon name="moon" class="icon-moon" />
        <Icon name="sun" class="icon-sun" />
    </button>
</template>
