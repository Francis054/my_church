<script setup>
import { computed } from 'vue';
import { dayAndMonth, formatDate, formatLongDate, formatTime } from '../../lib/format';
import ChurchMark from '../ChurchMark.vue';
import Icon from '../Icon.vue';

// A church's public website. The same component draws the real page at
// /c/:slug and the live preview in the branding studio.
const props = defineProps({
    church: { type: Object, required: true },
    events: { type: Array, required: true },
    announcements: { type: Array, required: true },
});

const SOCIAL_NAMES = {
    facebook: 'Facebook',
    instagram: 'Instagram',
    youtube: 'YouTube',
    whatsapp: 'WhatsApp',
    tiktok: 'TikTok',
    x: 'X',
};

const shows = (section) => !props.church.hidden_sections.includes(section);
const paragraphs = computed(() => (props.church.about ?? '').split(/\n\s*\n/).filter((text) => text.trim()));

// A section appears when the church has not hidden it and there is something to say.
const sections = computed(() =>
    [
        {
            id: 'about',
            label: 'About',
            on: shows('about') && (paragraphs.value.length || props.church.mission_statement),
        },
        { id: 'services', label: 'Services', on: shows('services') && props.church.service_times.length },
        { id: 'events', label: 'Events', on: shows('events') && props.events.length },
        { id: 'announcements', label: 'News', on: shows('announcements') && props.announcements.length },
        { id: 'contact', label: 'Contact', on: shows('contact') },
    ].filter((section) => section.on),
);
const visible = computed(() => Object.fromEntries(sections.value.map((section) => [section.id, true])));

const socials = computed(() =>
    Object.entries(props.church.social_links ?? {})
        .filter(([site, url]) => url && SOCIAL_NAMES[site])
        .map(([site, url]) => ({ site, url, name: SOCIAL_NAMES[site], icon: site === 'x' ? 'x-social' : site })),
);

function goTo(id, event) {
    event.currentTarget.closest('.site').querySelector(`#${id}`).scrollIntoView({ block: 'start' });
}
</script>

<template>
    <div class="site">
        <header class="site-bar">
            <div class="site-width site-bar-inner">
                <div class="site-brand">
                    <ChurchMark :church="church" />
                    <span>{{ church.name }}</span>
                </div>
                <nav class="site-nav" aria-label="Sections">
                    <a
                        v-for="section in sections"
                        :key="section.id"
                        :href="`#${section.id}`"
                        @click.prevent="goTo(section.id, $event)"
                    >
                        {{ section.label }}
                    </a>
                </nav>
                <slot name="bar-end" />
            </div>
        </header>

        <main>
            <section class="site-hero" :class="{ 'has-cover': church.cover_image_url }">
                <img v-if="church.cover_image_url" class="site-hero-cover" :src="church.cover_image_url" alt="" />
                <div class="site-width site-hero-inner">
                    <p class="site-hero-place"><Icon name="map-pin" /> {{ church.location }}</p>
                    <h1>{{ church.name }}</h1>
                    <p v-if="church.tagline" class="site-hero-tagline">{{ church.tagline }}</p>
                    <div class="site-hero-actions">
                        <a
                            v-if="visible.services"
                            class="btn btn-lg site-hero-btn"
                            href="#services"
                            @click.prevent="goTo('services', $event)"
                        >
                            Service times
                        </a>
                        <a
                            v-if="visible.contact"
                            class="btn btn-lg site-hero-btn site-hero-btn-quiet"
                            href="#contact"
                            @click.prevent="goTo('contact', $event)"
                        >
                            Find us
                        </a>
                    </div>
                </div>
            </section>

            <section v-if="visible.about" id="about" class="site-width site-section site-about">
                <div>
                    <div class="eyebrow">About us</div>
                    <h2 class="site-heading">Welcome to {{ church.name }}</h2>
                    <p v-for="text in paragraphs" :key="text" class="site-prose">{{ text }}</p>
                </div>
                <aside class="card">
                    <div class="card-body site-about-card">
                        <template v-if="church.mission_statement">
                            <div class="eyebrow">Our mission</div>
                            <p class="site-quote">{{ church.mission_statement }}</p>
                        </template>
                        <div class="eyebrow">Head pastor</div>
                        <p class="site-pastor">{{ church.head_pastor }}</p>
                    </div>
                </aside>
            </section>

            <section v-if="visible.services" id="services" class="site-band">
                <div class="site-width site-section">
                    <div class="eyebrow">Join us</div>
                    <h2 class="site-heading">Service times</h2>
                    <ul class="site-grid">
                        <li v-for="(service, index) in church.service_times" :key="index" class="card">
                            <div class="card-body">
                                <div class="eyebrow">{{ service.day }}</div>
                                <p class="site-time">{{ service.time ? formatTime(service.time) : '' }}</p>
                                <p class="site-muted">{{ service.name }}</p>
                            </div>
                        </li>
                    </ul>
                </div>
            </section>

            <section v-if="visible.events" id="events" class="site-width site-section">
                <div class="eyebrow">Coming up</div>
                <h2 class="site-heading">Events</h2>
                <ul class="site-list">
                    <li v-for="event in events" :key="event.id" class="card site-event">
                        <div class="date-tile" aria-hidden="true">
                            <span>{{ dayAndMonth(event.starts_at).month }}</span>
                            <strong>{{ dayAndMonth(event.starts_at).day }}</strong>
                        </div>
                        <div class="site-event-text">
                            <h3 class="card-title">{{ event.title }}</h3>
                            <p class="site-muted">
                                {{ formatLongDate(event.starts_at) }}, {{ formatTime(event.starts_at) }}
                                <template v-if="event.ends_at">to {{ formatTime(event.ends_at) }}</template>
                                <template v-if="event.location"> · {{ event.location }}</template>
                            </p>
                            <p v-if="event.description" class="site-prose">{{ event.description }}</p>
                        </div>
                    </li>
                </ul>
            </section>

            <section v-if="visible.announcements" id="announcements" class="site-band">
                <div class="site-width site-section">
                    <div class="eyebrow">Latest</div>
                    <h2 class="site-heading">News</h2>
                    <ul class="site-grid">
                        <li v-for="item in announcements" :key="item.id" class="card">
                            <div class="card-body">
                                <div class="eyebrow">{{ formatDate(item.posted_on) }}</div>
                                <h3 class="card-title">{{ item.title }}</h3>
                                <p class="site-prose">{{ item.body }}</p>
                            </div>
                        </li>
                    </ul>
                </div>
            </section>

            <section v-if="visible.contact" id="contact" class="site-width site-section">
                <div class="eyebrow">Visit or call</div>
                <h2 class="site-heading">Find us</h2>
                <ul class="site-contact">
                    <li>
                        <span class="feature-icon"><Icon name="map-pin" /></span>
                        <div>
                            <div class="datagrid-title">Address</div>
                            {{ church.address }}<br />{{ church.location }}
                        </div>
                    </li>
                    <li>
                        <span class="feature-icon"><Icon name="phone" /></span>
                        <div>
                            <div class="datagrid-title">Phone</div>
                            <a :href="`tel:${church.phone_number}`">{{ church.phone_number }}</a>
                        </div>
                    </li>
                    <li v-if="church.email">
                        <span class="feature-icon"><Icon name="mail" /></span>
                        <div>
                            <div class="datagrid-title">Email</div>
                            <a :href="`mailto:${church.email}`">{{ church.email }}</a>
                        </div>
                    </li>
                </ul>
            </section>
        </main>

        <footer class="site-footer">
            <div class="site-width site-footer-inner">
                <div class="site-brand">
                    <ChurchMark :church="church" />
                    <span>{{ church.name }}</span>
                </div>
                <ul v-if="socials.length" class="site-socials">
                    <li v-for="social in socials" :key="social.site">
                        <a
                            class="btn-action"
                            :href="social.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            :aria-label="social.name"
                        >
                            <Icon :name="social.icon" />
                        </a>
                    </li>
                </ul>
                <RouterLink class="site-staff-link" to="/login">Staff sign in</RouterLink>
            </div>
        </footer>
    </div>
</template>
