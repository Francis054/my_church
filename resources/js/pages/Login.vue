<script setup>
import { reactive } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import FormField from '../components/FormField.vue';
import ProductLogo from '../components/ProductLogo.vue';
import StandaloneLayout from '../layouts/StandaloneLayout.vue';
import { useForm } from '../lib/form';
import { signIn } from '../lib/session';

const route = useRoute();
const router = useRouter();
const form = useForm();
const credentials = reactive({ email: '', password: '', remember: false });

async function submit() {
    if (!(await form.submit(() => signIn(credentials)))) return;
    // Only ever return to a page inside the dashboard, never to another site.
    const next = String(route.query.next ?? '');
    router.push(next.startsWith('/app') ? next : '/app');
}
</script>

<template>
    <StandaloneLayout>
        <template #above><ProductLogo /></template>

        <h1 class="standalone-title">Sign in</h1>
        <p class="standalone-lead">Use your staff account to open your church's dashboard.</p>

        <form class="stack-form" @submit.prevent="submit">
            <p v-if="form.message && !form.errors.email" class="alert alert-danger" role="alert">{{ form.message }}</p>
            <FormField
                v-model="credentials.email"
                label="Email"
                type="email"
                autocomplete="username"
                required
                :error="form.errors.email"
            />
            <FormField
                v-model="credentials.password"
                label="Password"
                type="password"
                autocomplete="current-password"
                required
                :error="form.errors.password"
            />
            <label class="form-check">
                <input v-model="credentials.remember" type="checkbox" class="form-check-input" />
                <span class="form-check-label">Keep me signed in on this device</span>
            </label>
            <button type="submit" class="btn btn-primary btn-block" :disabled="form.busy">Sign in</button>
        </form>

        <template #below>
            <p class="standalone-note">New here? <RouterLink to="/register">Register your church</RouterLink></p>
        </template>
    </StandaloneLayout>
</template>
