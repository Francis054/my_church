<script setup>
import { computed, ref } from 'vue';
import { brandTokens } from '../lib/branding';
import { PALETTES } from '../lib/palettes';
import { currentMode } from '../lib/theme';

// A small mock of a church website that changes colour when a palette is
// picked. It uses the same code that themes real church pages.
const picked = ref(PALETTES[1]);
const corners = ref('soft');

const tokens = computed(() =>
    brandTokens({ ...picked.value, heading_font: 'serif', corner_style: corners.value }, currentMode()),
);
</script>

<template>
    <div class="brand-demo">
        <div class="card brand-demo-site" :style="tokens" aria-hidden="true">
            <div class="brand-demo-hero">
                <span class="church-mark church-mark-initials brand-demo-mark">YC</span>
                <h3>Your church name</h3>
                <p>Your welcome line goes here</p>
            </div>
            <div class="brand-demo-body">
                <div class="eyebrow">Service times</div>
                <div class="brand-demo-row"><strong>Sunday</strong> <span>9:00 am</span></div>
                <div class="brand-demo-row"><strong>Wednesday</strong> <span>6:30 pm</span></div>
                <span class="btn btn-primary btn-sm">Plan a visit</span>
            </div>
        </div>
        <fieldset class="brand-demo-controls">
            <legend class="form-label">Try a palette</legend>
            <div class="swatches">
                <label v-for="palette in PALETTES" :key="palette.name" class="swatch">
                    <input v-model="picked" type="radio" name="demo-palette" class="visually-hidden" :value="palette" />
                    <span class="swatch-colors" :title="palette.name">
                        <span :style="{ background: palette.primary_color }"></span>
                        <span :style="{ background: palette.accent_color }"></span>
                    </span>
                    <span class="visually-hidden">{{ palette.name }}</span>
                </label>
            </div>
            <div class="form-selectgroup">
                <label v-for="style in ['square', 'soft', 'round']" :key="style" class="form-selectgroup-item">
                    <input
                        v-model="corners"
                        type="radio"
                        name="demo-corners"
                        class="form-selectgroup-input"
                        :value="style"
                    />
                    <span class="form-selectgroup-label">{{ style }} corners</span>
                </label>
            </div>
        </fieldset>
    </div>
</template>
