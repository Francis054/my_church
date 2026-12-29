<script setup>
import { computed } from 'vue';

// A church's logo, or its initials on its own colour when it has no logo yet.
const props = defineProps({ church: { type: Object, required: true } });

const initials = computed(() =>
    props.church.name
        .split(/\s+/)
        .slice(0, 2)
        .map((word) => word[0])
        .join(''),
);
</script>

<template>
    <img v-if="church.logo_url" class="church-mark" :src="church.logo_url" alt="" />
    <span v-else class="church-mark church-mark-initials" aria-hidden="true">{{ initials }}</span>
</template>
