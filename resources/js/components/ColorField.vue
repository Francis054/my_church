<script setup>
import { ref, useId, watch } from 'vue';

// A colour picker with the hex code beside it, for people who know their code.
defineProps({ label: { type: String, required: true } });
const model = defineModel({ type: String, required: true });

const id = useId();
const typed = ref(model.value);
const invalid = ref(false);

watch(model, (value) => {
    typed.value = value;
    invalid.value = false;
});

function onTyped() {
    invalid.value = !/^#[0-9a-f]{6}$/i.test(typed.value);
    if (!invalid.value) model.value = typed.value.toLowerCase();
}
</script>

<template>
    <div class="field">
        <label class="form-label" :for="id">{{ label }}</label>
        <div class="color-field">
            <input v-model="model" type="color" class="color-field-picker" :aria-label="`${label}: pick`" />
            <input
                :id="id"
                v-model.trim="typed"
                class="form-control"
                :class="{ 'is-invalid': invalid }"
                maxlength="7"
                spellcheck="false"
                autocomplete="off"
                :aria-invalid="invalid ? 'true' : undefined"
                :aria-describedby="invalid ? `${id}-error` : undefined"
                @input="onTyped"
            />
        </div>
        <p v-if="invalid" :id="`${id}-error`" class="invalid-feedback">Use a code like #1a2b3c.</p>
    </div>
</template>
