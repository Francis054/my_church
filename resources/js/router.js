import { createRouter, createWebHistory } from 'vue-router';
import { can, loadSession, session } from './lib/session';
import { setBranding } from './lib/theme';

const APP_NAME = 'My Church';

// meta.guest: only for people who are not signed in.
// meta.staff: needs a signed-in user. meta.ability: needs a role (lib/session.js).
// meta.branded: the page sets a church's colours itself.
const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', component: () => import('./pages/Landing.vue') },
        { path: '/login', component: () => import('./pages/Login.vue'), meta: { title: 'Sign in', guest: true } },
        {
            path: '/register',
            component: () => import('./pages/Register.vue'),
            meta: { title: 'Register', guest: true },
        },
        // A church's public website. It sets that church's colours itself.
        { path: '/c/:slug', component: () => import('./pages/ChurchWebsite.vue'), meta: { branded: true } },
        {
            path: '/app',
            component: () => import('./layouts/AppLayout.vue'),
            meta: { staff: true, branded: true },
            children: [
                { path: '', component: () => import('./pages/Overview.vue'), meta: { title: 'Overview' } },
                {
                    path: 'members',
                    component: () => import('./pages/members/MemberList.vue'),
                    meta: { title: 'Members' },
                },
                {
                    path: 'members/new',
                    component: () => import('./pages/members/MemberForm.vue'),
                    meta: { title: 'Add a member', ability: 'records' },
                },
                {
                    path: 'members/:id(\\d+)',
                    component: () => import('./pages/members/MemberProfile.vue'),
                    meta: { title: 'Member' },
                },
                {
                    path: 'members/:id(\\d+)/edit',
                    component: () => import('./pages/members/MemberForm.vue'),
                    meta: { title: 'Edit member', ability: 'records' },
                },
                { path: 'events', component: () => import('./pages/Events.vue'), meta: { title: 'Events' } },
                {
                    path: 'announcements',
                    component: () => import('./pages/Announcements.vue'),
                    meta: { title: 'Announcements' },
                },
                {
                    path: 'tithes',
                    component: () => import('./pages/giving/Tithes.vue'),
                    meta: { title: 'Tithes', ability: 'money' },
                },
                {
                    path: 'dues',
                    component: () => import('./pages/giving/DuesList.vue'),
                    meta: { title: 'Dues', ability: 'money' },
                },
                {
                    path: 'dues/:id(\\d+)',
                    component: () => import('./pages/giving/DuesYear.vue'),
                    meta: { title: 'Dues statement', ability: 'money' },
                },
                {
                    path: 'settings/branding',
                    component: () => import('./pages/settings/Branding.vue'),
                    meta: { title: 'Branding', ability: 'settings' },
                },
                {
                    path: 'settings/church',
                    component: () => import('./pages/settings/ChurchDetails.vue'),
                    meta: { title: 'Church details', ability: 'settings' },
                },
                {
                    path: 'settings/staff',
                    component: () => import('./pages/settings/Staff.vue'),
                    meta: { title: 'Staff accounts', ability: 'settings' },
                },
                {
                    path: 'account/password',
                    component: () => import('./pages/ChangePassword.vue'),
                    meta: { title: 'Change password' },
                },
            ],
        },
        {
            path: '/:path(.*)*',
            component: () => import('./pages/NotFound.vue'),
            meta: { title: 'Page not found' },
        },
    ],
    scrollBehavior: (to, from, saved) => saved ?? { top: 0 },
});

// The server checks every request again; these guards only keep people away
// from pages that would show them nothing but errors.
router.beforeEach(async (to) => {
    await loadSession();
    if (to.meta.staff && !session.user) return { path: '/login', query: { next: to.fullPath } };
    if (to.meta.guest && session.user) return '/app';
    if (to.meta.ability && !can(to.meta.ability)) return '/app';
});

router.afterEach((to) => {
    // Pages that belong to a church set their own colours; the rest use ours.
    if (!to.meta.branded) setBranding(null);
    document.title = to.meta.title ? `${to.meta.title} · ${APP_NAME}` : APP_NAME;
});

export default router;
