<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch, watchEffect } from 'vue';
import { useRoute } from 'vue-router';
import ChurchMark from '../components/ChurchMark.vue';
import Icon from '../components/Icon.vue';
import ThemeToggle from '../components/ThemeToggle.vue';
import UserMenu from '../components/UserMenu.vue';
import { NAV } from '../lib/nav';
import { can, session } from '../lib/session';
import { setBranding } from '../lib/theme';

const route = useRoute();
const groups = computed(() => NAV.filter((group) => can(group.ability)));

// The dashboard wears the church's colours.
watchEffect(() => setBranding(session.church));

// Under 1024px the sidebar slides in over the page. While it is closed it is
// `inert`, so the Tab key cannot reach links nobody can see.
const narrow = window.matchMedia('(max-width: 1024px)');
const offCanvas = ref(narrow.matches);
const open = ref(false);
const sidebar = ref(null);
const hamburger = ref(null);

function syncWidth() {
    offCanvas.value = narrow.matches;
    if (!narrow.matches) open.value = false;
}

async function setOpen(value) {
    open.value = value;
    await nextTick();
    if (value) sidebar.value.querySelector('a')?.focus();
    else hamburger.value.focus();
}

function closeOnEscape(event) {
    if (event.key === 'Escape' && open.value) setOpen(false);
}

onMounted(() => {
    narrow.addEventListener('change', syncWidth);
    document.addEventListener('keydown', closeOnEscape);
});
onBeforeUnmount(() => {
    narrow.removeEventListener('change', syncWidth);
    document.removeEventListener('keydown', closeOnEscape);
});
watch(
    () => route.fullPath,
    () => (open.value = false),
);
</script>

<template>
    <a class="skip-link" href="#main">Skip to content</a>
    <!-- v-if: signing out empties the session a moment before the page changes -->
    <div v-if="session.user" class="app-shell" :class="{ 'sidebar-open': open }">
        <aside id="app-sidebar" ref="sidebar" class="sidebar" :inert="offCanvas && !open">
            <div class="sidebar-brand">
                <ChurchMark :church="session.church" />
                <div class="sidebar-brand-text">
                    <h2>{{ session.church.name }}</h2>
                    <span>{{ session.church.location }}</span>
                </div>
            </div>
            <nav class="sidebar-nav" aria-label="Main">
                <template v-for="group in groups" :key="group.label">
                    <div class="sidebar-nav-label">{{ group.label }}</div>
                    <ul>
                        <li v-for="item in group.items" :key="item.to">
                            <RouterLink
                                class="sidebar-nav-item"
                                :class="{
                                    active: item.to === '/app' ? route.path === '/app' : route.path.startsWith(item.to),
                                }"
                                :to="item.to"
                            >
                                <Icon :name="item.icon" /> {{ item.label }}
                            </RouterLink>
                        </li>
                    </ul>
                </template>
            </nav>
            <a class="sidebar-nav-item sidebar-foot" :href="`/c/${session.church.slug}`" target="_blank" rel="noopener">
                <Icon name="external-link" /> View website
            </a>
        </aside>
        <div class="sidebar-backdrop" @click="setOpen(false)"></div>

        <header class="topbar">
            <button
                ref="hamburger"
                type="button"
                class="sidebar-toggle"
                aria-controls="app-sidebar"
                :aria-expanded="open"
                aria-label="Menu"
                @click="setOpen(!open)"
            >
                <Icon name="menu" />
            </button>
            <div class="topbar-right">
                <ThemeToggle />
                <UserMenu />
            </div>
        </header>

        <main id="main" class="main-content" tabindex="-1">
            <div class="main-content-inner">
                <RouterView />
            </div>
        </main>
    </div>
</template>
