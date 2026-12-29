<script setup>
import { nextTick, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import FormField from '../components/FormField.vue';
import Icon from '../components/Icon.vue';
import ProductLogo from '../components/ProductLogo.vue';
import StandaloneLayout from '../layouts/StandaloneLayout.vue';
import { useForm } from '../lib/form';
import { register } from '../lib/session';
import { toast } from '../lib/toast';

const router = useRouter();
const form = useForm();
const step = ref(1);
const heading = ref(null);

const details = reactive({
    church: {
        name: '',
        head_pastor: '',
        phone_number: '',
        email: '',
        location: '',
        address: '',
        mission_statement: '',
    },
    first_name: '',
    last_name: '',
    email: '',
    phone_number: '',
    password: '',
    password_confirmation: '',
});

// The browser has already checked the required fields of the step's own form.
async function goTo(number) {
    step.value = number;
    await nextTick();
    heading.value.focus();
}

async function submit() {
    if (await form.submit(() => register(details))) {
        toast.success('Welcome! Your church is set up.');
        router.push('/app');
    } else if (Object.keys(form.errors).some((name) => name.startsWith('church.'))) {
        goTo(1);
    }
}
</script>

<template>
    <StandaloneLayout>
        <template #above><ProductLogo /></template>

        <ol class="steps" aria-label="Progress">
            <li :class="{ active: step === 1, done: step > 1 }" :aria-current="step === 1 ? 'step' : undefined">
                <span class="steps-number">1</span> Your church
            </li>
            <li :class="{ active: step === 2 }" :aria-current="step === 2 ? 'step' : undefined">
                <span class="steps-number">2</span> You
            </li>
        </ol>

        <p v-if="form.message" class="alert alert-danger" role="alert">{{ form.message }}</p>

        <form v-if="step === 1" class="stack-form" @submit.prevent="goTo(2)">
            <div>
                <h1 ref="heading" class="standalone-title" tabindex="-1">Register your church</h1>
                <p class="standalone-lead">Start with the church. You can change any of this later.</p>
            </div>
            <FormField
                v-model="details.church.name"
                label="Church name"
                required
                minlength="3"
                maxlength="120"
                :error="form.errors['church.name']"
            />
            <FormField
                v-model="details.church.head_pastor"
                label="Head pastor"
                required
                minlength="2"
                maxlength="90"
                :error="form.errors['church.head_pastor']"
            />
            <div class="form-grid">
                <FormField
                    v-model="details.church.phone_number"
                    label="Church phone"
                    type="tel"
                    inputmode="numeric"
                    pattern="[0-9]{10}"
                    title="10 digits"
                    hint="10 digits, like 0241234567"
                    required
                    :error="form.errors['church.phone_number']"
                />
                <FormField
                    v-model="details.church.email"
                    label="Church email"
                    type="email"
                    maxlength="255"
                    :error="form.errors['church.email']"
                />
            </div>
            <FormField
                v-model="details.church.location"
                label="Town or city"
                required
                maxlength="255"
                :error="form.errors['church.location']"
            />
            <FormField
                v-model="details.church.address"
                label="Address"
                required
                maxlength="255"
                :error="form.errors['church.address']"
            />
            <FormField
                v-model="details.church.mission_statement"
                label="Mission statement"
                as="textarea"
                maxlength="250"
                :error="form.errors['church.mission_statement']"
            />
            <button type="submit" class="btn btn-primary btn-block">
                Next: your account <Icon name="arrow-right" />
            </button>
        </form>

        <form v-else class="stack-form" @submit.prevent="submit">
            <div>
                <h1 ref="heading" class="standalone-title" tabindex="-1">Create your account</h1>
                <p class="standalone-lead">
                    You will be the admin of {{ details.church.name }}. You can add other staff after this.
                </p>
            </div>
            <div class="form-grid">
                <FormField
                    v-model="details.first_name"
                    label="First name"
                    autocomplete="given-name"
                    required
                    minlength="2"
                    maxlength="45"
                    :error="form.errors.first_name"
                />
                <FormField
                    v-model="details.last_name"
                    label="Last name"
                    autocomplete="family-name"
                    required
                    minlength="2"
                    maxlength="45"
                    :error="form.errors.last_name"
                />
            </div>
            <FormField
                v-model="details.email"
                label="Your email"
                type="email"
                autocomplete="username"
                required
                maxlength="255"
                :error="form.errors.email"
            />
            <FormField
                v-model="details.phone_number"
                label="Your phone"
                type="tel"
                inputmode="numeric"
                pattern="[0-9]{10}"
                title="10 digits"
                hint="10 digits, like 0241234567"
                required
                :error="form.errors.phone_number"
            />
            <div class="form-grid">
                <FormField
                    v-model="details.password"
                    label="Password"
                    type="password"
                    autocomplete="new-password"
                    hint="At least 10 characters"
                    required
                    minlength="10"
                    :error="form.errors.password"
                />
                <FormField
                    v-model="details.password_confirmation"
                    label="Password again"
                    type="password"
                    autocomplete="new-password"
                    required
                    minlength="10"
                />
            </div>
            <div class="form-actions">
                <button type="button" class="btn" @click="goTo(1)"><Icon name="arrow-left" /> Back</button>
                <button type="submit" class="btn btn-primary btn-grow" :disabled="form.busy">Create my church</button>
            </div>
        </form>

        <template #below>
            <p class="standalone-note">Already registered? <RouterLink to="/login">Sign in</RouterLink></p>
        </template>
    </StandaloneLayout>
</template>
