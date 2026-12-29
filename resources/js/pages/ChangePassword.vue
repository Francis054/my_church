<script setup>
import { reactive } from 'vue';
import FormField from '../components/FormField.vue';
import PageHeader from '../components/PageHeader.vue';
import { api } from '../lib/api';
import { useForm } from '../lib/form';
import { toast } from '../lib/toast';

const form = useForm();
const passwords = reactive({ current_password: '', password: '', password_confirmation: '' });

async function submit() {
    if (!(await form.submit(() => api.put('auth/password', passwords)))) return;
    Object.assign(passwords, { current_password: '', password: '', password_confirmation: '' });
    toast.success('Your password has been changed.');
}
</script>

<template>
    <PageHeader eyebrow="Your account" title="Change password" />
    <form class="card card-narrow" @submit.prevent="submit">
        <div class="card-body stack">
            <p class="card-subtitle">Changing your password signs you out on your other devices.</p>
            <FormField
                v-model="passwords.current_password"
                label="Current password"
                type="password"
                autocomplete="current-password"
                required
                :error="form.errors.current_password"
            />
            <FormField
                v-model="passwords.password"
                label="New password"
                type="password"
                autocomplete="new-password"
                hint="At least 10 characters"
                required
                minlength="10"
                :error="form.errors.password"
            />
            <FormField
                v-model="passwords.password_confirmation"
                label="New password again"
                type="password"
                autocomplete="new-password"
                required
                minlength="10"
            />
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary" :disabled="form.busy">Change password</button>
        </div>
    </form>
</template>
