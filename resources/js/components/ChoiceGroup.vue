<script setup>
import { useId } from 'vue';

// A few choices shown as pills: radio buttons underneath, so the arrow keys work.
defineProps({
    label: { type: String, required: true },
    options: { type: Array, required: true }, // [{ value, label }]
});
const model = defineModel({ type: String, required: true });
const name = useId();
</script>

<template>
    <fieldset class="choice-group">
        <legend class="form-label">{{ label }}</legend>
        <div class="form-selectgroup">
            <label v-for="option in options" :key="option.value" class="form-selectgroup-item">
                <input v-model="model" type="radio" class="form-selectgroup-input" :name="name" :value="option.value" />
                <span class="form-selectgroup-label">{{ option.label }}</span>
            </label>
        </div>
    </fieldset>
</template>
