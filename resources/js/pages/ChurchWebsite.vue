<script setup>
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import LoadingNote from '../components/LoadingNote.vue';
import ChurchSite from '../components/site/ChurchSite.vue';
import ThemeToggle from '../components/ThemeToggle.vue';
import { api } from '../lib/api';
import { setBranding } from '../lib/theme';
import NotFound from './NotFound.vue';

// The public page at /c/:slug. Anyone can open it; nobody needs to sign in.
const route = useRoute();
const site = ref(null);
const missing = ref(false);

async function load(slug) {
    site.value = null;
    missing.value = false;
    try {
        site.value = await api.get(`public/churches/${encodeURIComponent(slug)}`, { quiet: true });
    } catch (error) {
        if (error.status !== 404) throw error;
        missing.value = true;
        return;
    }
    setBranding(site.value.church);
    document.title = site.value.church.name;
}

watch(() => route.params.slug, load, { immediate: true });
</script>

<template>
    <NotFound v-if="missing" />
    <LoadingNote v-else-if="!site" />
    <ChurchSite
        v-else
        class="site-page"
        :church="site.church"
        :events="site.events"
        :announcements="site.announcements"
    >
        <template #bar-end><ThemeToggle /></template>
    </ChurchSite>
</template>
