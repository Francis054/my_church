<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import AudienceBadge from '../components/AudienceBadge.vue';
import BaseModal from '../components/BaseModal.vue';
import EmptyState from '../components/EmptyState.vue';
import FormField from '../components/FormField.vue';
import Icon from '../components/Icon.vue';
import LoadingNote from '../components/LoadingNote.vue';
import PageHeader from '../components/PageHeader.vue';
import SwitchField from '../components/SwitchField.vue';
import { dayAndMonth, formatLongDate, formatTime, today } from '../lib/format';
import { useForm } from '../lib/form';
import { useResource } from '../lib/resource';
import { can } from '../lib/session';
import { toast } from '../lib/toast';

const events = useResource('events');
const form = useForm();
const open = ref(false);
const values = reactive({});

// An event counts as coming up until the end of the day it starts on.
const groups = computed(() => {
    const comingUp = events.rows.value.filter((event) => event.starts_at >= today());
    const past = events.rows.value.filter((event) => event.starts_at < today());
    return [
        { title: 'Coming up', events: comingUp.reverse() }, // the API sends the latest first
        { title: 'Past', events: past },
    ].filter((group) => group.events.length);
});

function edit(event) {
    const blank = { id: null, title: '', description: '', location: '', starts_at: '', ends_at: '', is_public: true };
    Object.assign(values, blank, event);
    form.errors = {};
    form.message = '';
    open.value = true;
}

async function save() {
    if (!(await form.submit(() => events.save(values)))) return;
    open.value = false;
    toast.success(values.id ? 'Event updated.' : 'Event added.');
    await events.load();
}

function remove(event) {
    events.remove(event, {
        title: `Delete "${event.title}"?`,
        message: 'The event will be removed from the dashboard and the website.',
    });
}

onMounted(events.load);
</script>

<template>
    <PageHeader eyebrow="Church" title="Events">
        <button v-if="can('records')" type="button" class="btn btn-primary" @click="edit(null)">
            <Icon name="plus" /> Add event
        </button>
    </PageHeader>

    <LoadingNote v-if="!events.rows.value" />
    <section v-else-if="!events.rows.value.length" class="card">
        <EmptyState
            icon="calendar"
            title="No events yet"
            :text="
                can('records')
                    ? 'Add a service, a meeting or an outing. You choose whether the public can see it.'
                    : 'Nothing has been planned yet.'
            "
        />
    </section>
    <div v-else class="stack">
        <section v-for="group in groups" :key="group.title">
            <h2 class="list-heading">{{ group.title }}</h2>
            <ul class="item-list">
                <li v-for="event in group.events" :key="event.id" class="card item">
                    <div class="date-tile" aria-hidden="true">
                        <span>{{ dayAndMonth(event.starts_at).month }}</span>
                        <strong>{{ dayAndMonth(event.starts_at).day }}</strong>
                    </div>
                    <div class="item-text">
                        <h3 class="card-title">{{ event.title }} <AudienceBadge :is-public="event.is_public" /></h3>
                        <p class="item-meta">
                            {{ formatLongDate(event.starts_at) }}, {{ formatTime(event.starts_at) }}
                            <template v-if="event.ends_at">to {{ formatTime(event.ends_at) }}</template>
                            <template v-if="event.location"> · {{ event.location }}</template>
                        </p>
                        <p v-if="event.description" class="item-body">{{ event.description }}</p>
                    </div>
                    <div v-if="can('records')" class="btn-actions">
                        <button
                            type="button"
                            class="btn-action"
                            :aria-label="`Edit ${event.title}`"
                            @click="edit(event)"
                        >
                            <Icon name="edit" />
                        </button>
                        <button
                            type="button"
                            class="btn-action"
                            :aria-label="`Delete ${event.title}`"
                            @click="remove(event)"
                        >
                            <Icon name="trash" />
                        </button>
                    </div>
                </li>
            </ul>
        </section>
    </div>

    <BaseModal :open="open" :title="values.id ? 'Edit event' : 'Add an event'" @close="open = false">
        <form @submit.prevent="save">
            <div class="modal-body">
                <p v-if="form.message" class="alert alert-danger" role="alert">{{ form.message }}</p>
                <FormField v-model="values.title" label="Title" required maxlength="120" :error="form.errors.title" />
                <div class="form-grid">
                    <FormField
                        v-model="values.starts_at"
                        label="Starts"
                        type="datetime-local"
                        required
                        :error="form.errors.starts_at"
                    />
                    <FormField
                        v-model="values.ends_at"
                        label="Ends"
                        type="datetime-local"
                        :min="values.starts_at"
                        :error="form.errors.ends_at"
                    />
                </div>
                <FormField v-model="values.location" label="Place" maxlength="255" :error="form.errors.location" />
                <FormField
                    v-model="values.description"
                    label="Details"
                    as="textarea"
                    maxlength="3000"
                    :error="form.errors.description"
                />
                <SwitchField
                    v-model="values.is_public"
                    label="Show on the church website"
                    description="When this is off, only signed-in staff can see the event."
                />
            </div>
            <footer class="modal-footer">
                <button type="button" class="btn" @click="open = false">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="form.busy">
                    {{ values.id ? 'Save' : 'Add event' }}
                </button>
            </footer>
        </form>
    </BaseModal>
</template>
