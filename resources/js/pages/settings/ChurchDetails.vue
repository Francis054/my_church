<script setup>
import { reactive } from 'vue';
import FormField from '../../components/FormField.vue';
import PageHeader from '../../components/PageHeader.vue';
import { api } from '../../lib/api';
import { useForm } from '../../lib/form';
import { session, setChurch } from '../../lib/session';
import { toast } from '../../lib/toast';

const form = useForm();
const { name, head_pastor, phone_number, email, location, address, mission_statement } = session.church;
const details = reactive({ name, head_pastor, phone_number, email, location, address, mission_statement });

async function save() {
    if (await form.submit(async () => setChurch(await api.put('church', details))))
        toast.success('Church details saved.');
}
</script>

<template>
    <PageHeader eyebrow="Settings" title="Church details" />
    <form class="card card-medium" @submit.prevent="save">
        <div class="card-body stack-form">
            <p v-if="form.message" class="alert alert-danger" role="alert">{{ form.message }}</p>
            <p class="card-subtitle">These details appear on your website and at the top of the dashboard.</p>
            <div class="form-grid">
                <FormField
                    v-model="details.name"
                    label="Church name"
                    required
                    minlength="3"
                    maxlength="120"
                    :error="form.errors.name"
                />
                <FormField
                    v-model="details.head_pastor"
                    label="Head pastor"
                    required
                    minlength="2"
                    maxlength="90"
                    :error="form.errors.head_pastor"
                />
                <FormField
                    v-model="details.phone_number"
                    label="Phone"
                    type="tel"
                    inputmode="numeric"
                    pattern="[0-9]{10}"
                    title="10 digits"
                    hint="10 digits, like 0241234567"
                    required
                    :error="form.errors.phone_number"
                />
                <FormField
                    v-model="details.email"
                    label="Email"
                    type="email"
                    maxlength="255"
                    :error="form.errors.email"
                />
                <FormField
                    v-model="details.location"
                    label="Town or city"
                    required
                    maxlength="255"
                    :error="form.errors.location"
                />
                <FormField
                    v-model="details.address"
                    label="Address"
                    required
                    maxlength="255"
                    :error="form.errors.address"
                />
                <FormField
                    v-model="details.mission_statement"
                    class="span-all"
                    label="Mission statement"
                    as="textarea"
                    maxlength="250"
                    :error="form.errors.mission_statement"
                />
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary" :disabled="form.busy">Save details</button>
        </div>
    </form>
</template>
