<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { brandTokens } from '../../lib/branding';
import { currentMode } from '../../lib/theme';
import ChoiceGroup from '../ChoiceGroup.vue';
import ChurchSite from './ChurchSite.vue';

// The church website inside a frame, drawn with unsaved choices.
const props = defineProps({
    church: { type: Object, required: true },
    events: { type: Array, required: true },
    announcements: { type: Array, required: true },
});

const DESKTOP_WIDTH = 1180;
const PHONE_WIDTH = 390;

// On a small screen the phone layout is the one that is readable in the frame.
const device = ref(window.matchMedia('(max-width: 768px)').matches ? 'phone' : 'desktop');
const mode = ref(currentMode());
const frame = ref(null);
const frameWidth = ref(DESKTOP_WIDTH);

// A church set to light or dark is shown that way; "follow device" can be
// looked at both ways with the switch.
watch(
    () => props.church.theme_mode,
    (choice) => (mode.value = choice === 'system' ? currentMode() : choice),
    { immediate: true },
);

// The desktop site is laid out at full width, then shrunk to fit the frame.
const page = computed(() => {
    const width = device.value === 'desktop' ? DESKTOP_WIDTH : PHONE_WIDTH;
    return { width: `${width}px`, zoom: Math.min(1, frameWidth.value / width) };
});

const observer = new ResizeObserver(([entry]) => (frameWidth.value = entry.contentRect.width));
onMounted(() => observer.observe(frame.value));
onBeforeUnmount(() => observer.disconnect());
</script>

<template>
    <section class="card preview" aria-label="Website preview">
        <div class="card-header">
            <h2 class="card-title">Live preview</h2>
            <div class="card-actions preview-switches">
                <ChoiceGroup
                    v-model="device"
                    label="Screen"
                    :options="[
                        { value: 'desktop', label: 'Desktop' },
                        { value: 'phone', label: 'Phone' },
                    ]"
                />
                <ChoiceGroup
                    v-model="mode"
                    label="Theme"
                    :options="[
                        { value: 'light', label: 'Light' },
                        { value: 'dark', label: 'Dark' },
                    ]"
                />
            </div>
        </div>
        <div ref="frame" class="preview-frame">
            <!-- inert: the preview is a picture of the site, not a second page to tab through -->
            <ChurchSite
                class="preview-page"
                inert
                :data-theme="mode"
                :style="{ ...brandTokens(church, mode), ...page }"
                :church="church"
                :events="events"
                :announcements="announcements"
            />
        </div>
    </section>
</template>
