<script setup>
import { onMounted, ref, useId, watch } from 'vue';
import Icon from './Icon.vue';

const props = defineProps({
    open: { type: Boolean, required: true },
    title: { type: String, required: true },
});
const emit = defineEmits(['close']);

const dialog = ref(null);
const titleId = useId();

// The native <dialog> traps focus, closes on Escape and returns focus to the
// button that opened it. We only keep it in step with the `open` prop.
function sync() {
    if (!props.open && dialog.value.open) dialog.value.close();
    if (props.open && !dialog.value.open) {
        dialog.value.showModal();
        // Start on the safe button of a question, or the first field of a form,
        // instead of the close button in the corner.
        dialog.value.querySelector('[autofocus], .form-control:not(:disabled), .form-select')?.focus();
    }
}

onMounted(sync);
// post: wait until the dialog's content is on the page before focusing into it
watch(() => props.open, sync, { flush: 'post' });
</script>

<template>
    <!-- A click on the dialog element itself is a click on the backdrop. -->
    <dialog ref="dialog" class="modal" :aria-labelledby="titleId" @close="emit('close')" @click.self="emit('close')">
        <header class="modal-header">
            <h2 :id="titleId" class="modal-title">{{ title }}</h2>
            <button type="button" class="btn-action" aria-label="Close" @click="emit('close')">
                <Icon name="x" />
            </button>
        </header>
        <slot v-if="open" />
    </dialog>
</template>
