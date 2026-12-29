import { createRouter, createWebHistory } from 'vue-router';
import { setBranding } from './lib/theme';

const APP_NAME = 'My Church';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        {
            path: '/:path(.*)*',
            component: () => import('./pages/NotFound.vue'),
            meta: { title: 'Page not found' },
        },
    ],
    scrollBehavior: (to, from, saved) => saved ?? { top: 0 },
});

router.afterEach((to) => {
    // Pages that belong to a church set their own colours; the rest use ours.
    if (!to.meta.branded) setBranding(null);
    document.title = to.meta.title ? `${to.meta.title} · ${APP_NAME}` : APP_NAME;
});

export default router;
