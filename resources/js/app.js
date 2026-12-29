import { createApp } from 'vue';
import App from './App.vue';
import { whenSignedOut } from './lib/api';
import { forgetSession } from './lib/session';
import router from './router';

// The session ran out while the page was open: go back to sign in, then return.
whenSignedOut(() => {
    forgetSession();
    router.push({ path: '/login', query: { next: router.currentRoute.value.fullPath } });
});

createApp(App).use(router).mount('#app');
