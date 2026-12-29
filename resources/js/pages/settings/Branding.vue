<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { onBeforeRouteLeave } from 'vue-router';
import ChoiceGroup from '../../components/ChoiceGroup.vue';
import ColorField from '../../components/ColorField.vue';
import FormField from '../../components/FormField.vue';
import Icon from '../../components/Icon.vue';
import ImageUpload from '../../components/ImageUpload.vue';
import PageHeader from '../../components/PageHeader.vue';
import SitePreview from '../../components/site/SitePreview.vue';
import { api } from '../../lib/api';
import { confirm } from '../../lib/confirm';
import { useForm } from '../../lib/form';
import { PALETTES } from '../../lib/palettes';
import { session, setChurch } from '../../lib/session';
import { toast } from '../../lib/toast';
import ServiceTimes from './ServiceTimes.vue';

const SOCIAL_SITES = [
    { key: 'facebook', label: 'Facebook' },
    { key: 'instagram', label: 'Instagram' },
    { key: 'youtube', label: 'YouTube' },
    { key: 'whatsapp', label: 'WhatsApp' },
    { key: 'tiktok', label: 'TikTok' },
    { key: 'x', label: 'X' },
];

const SECTIONS = [
    { key: 'about', label: 'About us', text: 'Your welcome text and mission' },
    { key: 'services', label: 'Service times', text: 'When you meet each week' },
    { key: 'events', label: 'Events', text: 'Public events that are coming up' },
    { key: 'announcements', label: 'News', text: 'Your public announcements' },
    { key: 'contact', label: 'Find us', text: 'Address, phone and email' },
];

/** The part of a church this page edits, as a fresh copy. */
function choicesOf(church) {
    return {
        tagline: church.tagline ?? '',
        about: church.about ?? '',
        primary_color: church.primary_color.toLowerCase(),
        accent_color: church.accent_color.toLowerCase(),
        theme_mode: church.theme_mode,
        heading_font: church.heading_font,
        corner_style: church.corner_style,
        service_times: church.service_times.map((service) => ({ ...service })),
        social_links: Object.fromEntries(SOCIAL_SITES.map(({ key }) => [key, church.social_links[key] ?? ''])),
        hidden_sections: SECTIONS.map(({ key }) => key).filter((key) => church.hidden_sections.includes(key)),
    };
}

const form = useForm();
const draft = reactive(choicesOf(session.church));
const unsaved = computed(() => JSON.stringify(draft) !== JSON.stringify(choicesOf(session.church)));

// The preview shows the saved church with the unsaved choices on top. Images
// save by themselves, so they come from the session.
const previewChurch = computed(() => ({ ...session.church, ...draft }));
const site = ref({ events: [], announcements: [] });

const paletteInUse = computed(() =>
    PALETTES.find(
        (palette) => palette.primary_color === draft.primary_color && palette.accent_color === draft.accent_color,
    ),
);

function usePalette(palette) {
    draft.primary_color = palette.primary_color;
    draft.accent_color = palette.accent_color;
}

function toggleSection(key, show) {
    const hidden = new Set(draft.hidden_sections);
    if (show) hidden.delete(key);
    else hidden.add(key);
    draft.hidden_sections = SECTIONS.map((section) => section.key).filter((name) => hidden.has(name));
}

function discard() {
    Object.assign(draft, choicesOf(session.church));
    form.errors = {};
    form.message = '';
}

async function save() {
    if (await form.submit(async () => setChurch(await api.put('church/branding', draft)))) {
        discard(); // picks up the saved values as the server stored them
        toast.success('Branding saved. Your dashboard and website now use it.');
    }
}

// Two ways to lose work: a link inside the app, and closing or reloading the tab.
onBeforeRouteLeave(async () => {
    if (!unsaved.value) return true;
    return confirm({
        title: 'Leave without saving?',
        message: 'Your branding changes have not been saved and will be lost.',
        action: 'Leave',
    });
});

function warnBeforeClosing(event) {
    if (unsaved.value) event.preventDefault();
}

onMounted(async () => {
    window.addEventListener('beforeunload', warnBeforeClosing);
    const { events, announcements } = await api.get(`public/churches/${session.church.slug}`);
    site.value = { events, announcements };
});
onBeforeUnmount(() => window.removeEventListener('beforeunload', warnBeforeClosing));
</script>

<template>
    <PageHeader eyebrow="Settings" title="Branding">
        <a class="btn btn-secondary" :href="`/c/${session.church.slug}`" target="_blank" rel="noopener">
            <Icon name="external-link" /> View website
        </a>
    </PageHeader>

    <div class="studio">
        <form id="branding-form" class="stack" @submit.prevent="save">
            <section class="card">
                <div class="card-header"><h2 class="card-title">Logo and cover photo</h2></div>
                <div class="card-body stack-form">
                    <ImageUpload
                        image="logo"
                        label="Logo"
                        :url="session.church.logo_url"
                        :max-mb="1"
                        hint="PNG, JPG or WebP, up to 1 MB. A square image works best. Saved as soon as you choose it."
                    />
                    <ImageUpload
                        image="cover_image"
                        label="Cover photo"
                        :url="session.church.cover_image_url"
                        :max-mb="4"
                        hint="A wide photo for the top of your website, up to 4 MB. Saved as soon as you choose it."
                    />
                </div>
            </section>

            <section class="card">
                <div class="card-header"><h2 class="card-title">Colours</h2></div>
                <div class="card-body stack-form">
                    <fieldset class="choice-group">
                        <legend class="form-label">Suggested palettes</legend>
                        <div class="swatches">
                            <label v-for="palette in PALETTES" :key="palette.name" class="swatch">
                                <input
                                    type="radio"
                                    name="palette"
                                    class="visually-hidden"
                                    :checked="palette === paletteInUse"
                                    @change="usePalette(palette)"
                                />
                                <span class="swatch-colors" :title="palette.name">
                                    <span :style="{ background: palette.primary_color }"></span>
                                    <span :style="{ background: palette.accent_color }"></span>
                                </span>
                                <span class="visually-hidden">{{ palette.name }}</span>
                            </label>
                        </div>
                    </fieldset>
                    <div class="form-grid">
                        <ColorField v-model="draft.primary_color" label="Main colour" />
                        <ColorField v-model="draft.accent_color" label="Accent colour" />
                    </div>
                    <p class="form-text">
                        Pick any colour you like. Where it would be hard to read, we use a darker or lighter shade of it
                        for text, and choose black or white for words on top of it.
                    </p>
                </div>
            </section>

            <section class="card">
                <div class="card-header"><h2 class="card-title">Look</h2></div>
                <div class="card-body stack-form">
                    <ChoiceGroup
                        v-model="draft.theme_mode"
                        label="Light or dark"
                        :options="[
                            { value: 'light', label: 'Light' },
                            { value: 'dark', label: 'Dark' },
                            { value: 'system', label: 'Follow the visitor\'s device' },
                        ]"
                    />
                    <ChoiceGroup
                        v-model="draft.heading_font"
                        label="Heading font"
                        :options="[
                            { value: 'sans', label: 'Modern (sans)' },
                            { value: 'serif', label: 'Classic (serif)' },
                        ]"
                    />
                    <ChoiceGroup
                        v-model="draft.corner_style"
                        label="Corners"
                        :options="[
                            { value: 'square', label: 'Square' },
                            { value: 'soft', label: 'Soft' },
                            { value: 'round', label: 'Round' },
                        ]"
                    />
                    <p class="form-text">Visitors and staff can still switch between light and dark for themselves.</p>
                </div>
            </section>

            <section class="card">
                <div class="card-header"><h2 class="card-title">Words</h2></div>
                <div class="card-body stack-form">
                    <FormField
                        v-model="draft.tagline"
                        label="Welcome line"
                        maxlength="120"
                        hint="One short line under your church's name."
                        :error="form.errors.tagline"
                    />
                    <FormField
                        v-model="draft.about"
                        label="About your church"
                        as="textarea"
                        rows="6"
                        maxlength="3000"
                        hint="Leave an empty line between paragraphs."
                        :error="form.errors.about"
                    />
                </div>
            </section>

            <section class="card">
                <div class="card-header"><h2 class="card-title">Service times</h2></div>
                <div class="card-body">
                    <ServiceTimes v-model="draft.service_times" :errors="form.errors" />
                </div>
            </section>

            <section class="card">
                <div class="card-header"><h2 class="card-title">Social links</h2></div>
                <div class="card-body form-grid">
                    <FormField
                        v-for="social in SOCIAL_SITES"
                        :key="social.key"
                        v-model="draft.social_links[social.key]"
                        :label="social.label"
                        type="url"
                        maxlength="255"
                        pattern="https://.+"
                        title="A full address that starts with https://"
                        placeholder="https://"
                        :error="form.errors[`social_links.${social.key}`]"
                    />
                </div>
            </section>

            <section class="card">
                <div class="card-header"><h2 class="card-title">Website sections</h2></div>
                <div class="card-body stack-form">
                    <label v-for="section in SECTIONS" :key="section.key" class="form-check form-switch">
                        <input
                            type="checkbox"
                            class="form-check-input"
                            :checked="!draft.hidden_sections.includes(section.key)"
                            @change="toggleSection(section.key, $event.target.checked)"
                        />
                        <span class="form-check-label">
                            {{ section.label }}
                            <span class="form-check-description">{{ section.text }}</span>
                        </span>
                    </label>
                    <p class="form-text">A section with nothing in it stays off the website by itself.</p>
                </div>
            </section>
        </form>

        <SitePreview
            class="studio-preview"
            :church="previewChurch"
            :events="site.events"
            :announcements="site.announcements"
        />
    </div>

    <div class="card save-bar">
        <p role="status">
            <template v-if="form.message">{{ form.message }}</template>
            <template v-else>{{ unsaved ? 'You have unsaved changes.' : 'Everything is saved.' }}</template>
        </p>
        <button type="button" class="btn" :disabled="!unsaved || form.busy" @click="discard">Discard</button>
        <button type="submit" form="branding-form" class="btn btn-primary" :disabled="!unsaved || form.busy">
            Save changes
        </button>
    </div>
</template>
