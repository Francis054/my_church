import { createApp } from 'vue';
import App from './App.vue';
import { ApiError, whenSignedOut } from './lib/api';
import { forgetSession } from './lib/session';
import { toast } from './lib/toast';
import router from './router';

// The session ran out while the page was open: go back to sign in, then return.
whenSignedOut(() => {
    forgetSession();
    router.push({ path: '/login', query: { next: router.currentRoute.value.fullPath } });
});

const app = createApp(App);

// A failed request that no form caught (loading a list, say) still tells the person.
app.config.errorHandler = (error) => {
    if (!(error instanceof ApiError)) throw error;
    if (error.status !== 401) toast.error(error.message);
};

app.use(router).mount('#app');
