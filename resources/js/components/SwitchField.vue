<script setup>
defineProps({
    label: { type: String, required: true },
    description: { type: String, default: '' },
});
const model = defineModel({ type: Boolean, required: true });
</script>

<template>
    <label class="form-check form-switch">
        <input v-model="model" type="checkbox" class="form-check-input" />
        <span class="form-check-label">
            {{ label }}
            <span v-if="description" class="form-check-description">{{ description }}</span>
        </span>
    </label>
</template>
