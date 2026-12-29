<script setup>
import { computed, useAttrs, useId } from 'vue';

// A label above a control, with the hint and the error tied to it for screen
// readers. Extra attributes (type, required, autocomplete...) go to the control;
// a class goes to the wrapper, so the field can be placed in a grid.
defineOptions({ inheritAttrs: false });
const attrs = useAttrs();
const controlAttrs = computed(() => ({ ...attrs, class: undefined }));

const props = defineProps({
    label: { type: String, required: true },
    as: { type: String, default: 'input' }, // input, textarea or select
    options: { type: Array, default: () => [] }, // for select: [{ value, label }]
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
});
const model = defineModel({ type: [String, Number], default: '' });

const id = useId();
const describedBy = computed(() => {
    const ids = [props.hint && `${id}-hint`, props.error && `${id}-error`].filter(Boolean);
    return ids.length ? ids.join(' ') : undefined;
});
</script>

<template>
    <div class="field" :class="attrs.class">
        <label class="form-label" :for="id">
            {{ label }}
            <span v-if="!('required' in attrs)" class="form-label-optional">optional</span>
        </label>
        <select
            v-if="as === 'select'"
            :id="id"
            v-model="model"
            class="form-select"
            :class="{ 'is-invalid': error }"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="describedBy"
            v-bind="controlAttrs"
        >
            <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
        </select>
        <textarea
            v-else-if="as === 'textarea'"
            :id="id"
            v-model="model"
            class="form-control"
            :class="{ 'is-invalid': error }"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="describedBy"
            v-bind="controlAttrs"
        ></textarea>
        <input
            v-else
            :id="id"
            v-model="model"
            class="form-control"
            :class="{ 'is-invalid': error }"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="describedBy"
            v-bind="controlAttrs"
        />
        <p v-if="hint" :id="`${id}-hint`" class="form-text">{{ hint }}</p>
        <p v-if="error" :id="`${id}-error`" class="invalid-feedback">{{ error }}</p>
    </div>
</template>
