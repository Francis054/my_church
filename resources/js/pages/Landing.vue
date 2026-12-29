<script setup>
import BrandDemo from '../components/BrandDemo.vue';
import Icon from '../components/Icon.vue';
import ProductLogo from '../components/ProductLogo.vue';
import ThemeToggle from '../components/ThemeToggle.vue';
import { session } from '../lib/session';

const FEATURES = [
    {
        icon: 'users',
        title: 'Members',
        text: 'One list of everyone in the church, with their contacts, family details and position. Search it, filter it, or download it as a spreadsheet.',
    },
    {
        icon: 'coin',
        title: 'Tithes and dues',
        text: 'Record what each member gives. Set the dues for a year and see at once who has paid and who still owes.',
    },
    {
        icon: 'calendar',
        title: 'Events and announcements',
        text: 'Plan what is coming up. Choose which items the public can see and which are for staff only.',
    },
    {
        icon: 'world',
        title: 'A website for your church',
        text: 'Every church gets its own page with service times, events, news and contact details. It updates as you work.',
    },
    {
        icon: 'palette',
        title: 'Your logo and colours',
        text: 'Upload your logo, pick your colours, corners and heading font. The dashboard and the website both follow.',
    },
    {
        icon: 'shield',
        title: 'Roles for your team',
        text: 'Give each person an admin, treasurer or secretary account. Only the people who handle money can see it.',
    },
];

const STEPS = [
    {
        title: 'Register your church',
        text: 'Enter the church details and create your own admin account. It takes two short steps.',
    },
    {
        title: 'Make it yours',
        text: 'Add your logo, colours and service times in the branding studio and watch the preview change.',
    },
    { title: 'Invite your team', text: 'Create accounts for your treasurer and secretary, then start adding members.' },
];
</script>

<template>
    <div class="landing">
        <header class="landing-bar">
            <div class="landing-width landing-bar-inner">
                <ProductLogo />
                <nav class="landing-bar-actions" aria-label="Account">
                    <ThemeToggle />
                    <RouterLink v-if="session.user" class="btn btn-primary" to="/app">Open dashboard</RouterLink>
                    <template v-else>
                        <RouterLink class="btn btn-secondary" to="/login">Sign in</RouterLink>
                        <RouterLink class="btn btn-primary landing-hide-narrow" to="/register">Register</RouterLink>
                    </template>
                </nav>
            </div>
        </header>

        <main>
            <section class="landing-width landing-hero">
                <div>
                    <div class="eyebrow">Church management</div>
                    <h1 class="landing-title">Your church office, in one place.</h1>
                    <p class="landing-lead">
                        Keep your members, tithes, dues, events and announcements together, and give your church a
                        website in its own colours.
                    </p>
                    <div class="landing-cta">
                        <RouterLink class="btn btn-primary btn-lg" to="/register">
                            Register your church <Icon name="arrow-right" />
                        </RouterLink>
                        <RouterLink class="btn btn-secondary btn-lg" to="/login">Sign in</RouterLink>
                    </div>
                </div>
                <BrandDemo />
            </section>

            <section class="landing-width landing-section" aria-labelledby="features-title">
                <div class="eyebrow">What it does</div>
                <h2 id="features-title" class="landing-heading">Everything the church office keeps track of</h2>
                <div class="landing-grid">
                    <article v-for="feature in FEATURES" :key="feature.title" class="card">
                        <div class="card-body">
                            <div class="feature-icon"><Icon :name="feature.icon" /></div>
                            <h3 class="card-title">{{ feature.title }}</h3>
                            <p class="landing-text">{{ feature.text }}</p>
                        </div>
                    </article>
                </div>
            </section>

            <section class="landing-width landing-section" aria-labelledby="steps-title">
                <div class="eyebrow">Getting started</div>
                <h2 id="steps-title" class="landing-heading">Three steps to set up</h2>
                <ol class="landing-steps">
                    <li v-for="(step, index) in STEPS" :key="step.title">
                        <span class="landing-step-number" aria-hidden="true">{{ index + 1 }}</span>
                        <h3 class="card-title">{{ step.title }}</h3>
                        <p class="landing-text">{{ step.text }}</p>
                    </li>
                </ol>
            </section>

            <section class="landing-width landing-section">
                <div class="card landing-final">
                    <h2 class="landing-heading">Ready to begin?</h2>
                    <p class="landing-text">Register your church and set up your dashboard and website today.</p>
                    <RouterLink class="btn btn-primary btn-lg" to="/register">Register your church</RouterLink>
                </div>
            </section>
        </main>

        <footer class="landing-width landing-footer">
            <ProductLogo />
            <span>Church management for members, giving, events and your website.</span>
        </footer>
    </div>
</template>
