<script setup>
import FormField from '../../components/FormField.vue';
import Icon from '../../components/Icon.vue';

// The list of weekly services on the church website.
defineProps({ errors: { type: Object, required: true } });
const services = defineModel({ type: Array, required: true });

const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const MOST = 10; // the server's limit
</script>

<template>
    <div class="stack-form">
        <p v-if="!services.length" class="form-text">No services yet. Add your first one.</p>
        <fieldset v-for="(service, index) in services" :key="index" class="service-row">
            <legend class="visually-hidden">Service {{ index + 1 }}</legend>
            <FormField
                v-model="service.day"
                label="Day"
                as="select"
                required
                :options="DAYS.map((day) => ({ value: day, label: day }))"
                :error="errors[`service_times.${index}.day`]"
            />
            <FormField
                v-model="service.time"
                label="Time"
                type="time"
                required
                :error="errors[`service_times.${index}.time`]"
            />
            <FormField
                v-model="service.name"
                class="service-row-name"
                label="Name"
                required
                maxlength="60"
                placeholder="Family service"
                :error="errors[`service_times.${index}.name`]"
            />
            <button
                type="button"
                class="btn-action"
                :aria-label="`Remove service ${index + 1}`"
                @click="services.splice(index, 1)"
            >
                <Icon name="trash" />
            </button>
        </fieldset>
        <div>
            <button
                type="button"
                class="btn btn-secondary btn-sm"
                :disabled="services.length >= MOST"
                @click="services.push({ day: 'Sunday', time: '09:00', name: '' })"
            >
                <Icon name="plus" /> Add a service
            </button>
        </div>
    </div>
</template>
