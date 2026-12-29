<script setup>
import { ref, useId } from 'vue';
import { api } from '../lib/api';
import { confirm } from '../lib/confirm';
import { setChurch } from '../lib/session';
import { toast } from '../lib/toast';
import Icon from './Icon.vue';

// Upload, replace or remove one of the church's images. It saves straight away.
const props = defineProps({
    image: { type: String, required: true }, // "logo" or "cover_image"
    label: { type: String, required: true },
    url: { type: String, default: null },
    hint: { type: String, required: true },
    maxMb: { type: Number, required: true },
});

const TYPES = ['image/png', 'image/jpeg', 'image/webp'];
const id = useId();
const busy = ref(false);
const error = ref('');
const dragOver = ref(false);

async function send(file) {
    dragOver.value = false;
    if (!file) return;
    // The server checks again; this only gives a faster answer.
    if (!TYPES.includes(file.type)) return (error.value = 'Choose a PNG, JPG or WebP image.');
    if (file.size > props.maxMb * 1024 * 1024) return (error.value = `The file must be ${props.maxMb} MB or smaller.`);

    busy.value = true;
    error.value = '';
    try {
        setChurch(await api.upload(`church/images/${props.image}`, file));
        toast.success(`${props.label} saved.`);
    } catch (problem) {
        error.value = problem.fields?.file ?? problem.message;
    } finally {
        busy.value = false;
    }
}

async function remove() {
    const sure = await confirm({
        title: `Remove the ${props.label.toLowerCase()}?`,
        message: 'The file will be deleted.',
        action: 'Remove',
    });
    if (!sure) return;
    setChurch(await api.delete(`church/images/${props.image}`));
    toast.success(`${props.label} removed.`);
}
</script>

<template>
    <div class="field">
        <span :id="`${id}-label`" class="form-label">{{ label }}</span>
        <div
            class="dropzone image-upload"
            :class="{ 'is-over': dragOver }"
            @dragover.prevent="dragOver = true"
            @dragleave="dragOver = false"
            @drop.prevent="send($event.dataTransfer.files[0])"
        >
            <img
                v-if="url"
                class="image-upload-preview"
                :class="`image-upload-${image}`"
                :src="url"
                :alt="`Current ${label.toLowerCase()}`"
            />
            <span v-else class="image-upload-empty"><Icon name="photo" /></span>
            <div class="image-upload-actions">
                <label class="btn btn-secondary btn-sm" :class="{ disabled: busy }">
                    <Icon name="upload" /> {{ busy ? 'Uploading…' : url ? 'Replace' : 'Choose a file' }}
                    <input
                        type="file"
                        class="visually-hidden"
                        accept="image/png,image/jpeg,image/webp"
                        :disabled="busy"
                        :aria-labelledby="`${id}-label`"
                        :aria-describedby="`${id}-hint`"
                        @change="
                            send($event.target.files[0]);
                            $event.target.value = '';
                        "
                    />
                </label>
                <button v-if="url" type="button" class="btn btn-sm" :disabled="busy" @click="remove">
                    <Icon name="trash" /> Remove
                </button>
            </div>
        </div>
        <p :id="`${id}-hint`" class="form-text">{{ hint }}</p>
        <p v-if="error" class="invalid-feedback" role="alert">{{ error }}</p>
    </div>
</template>
