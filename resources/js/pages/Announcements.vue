<script setup>
import { onMounted, reactive, ref } from 'vue';
import AudienceBadge from '../components/AudienceBadge.vue';
import BaseModal from '../components/BaseModal.vue';
import EmptyState from '../components/EmptyState.vue';
import FormField from '../components/FormField.vue';
import Icon from '../components/Icon.vue';
import LoadingNote from '../components/LoadingNote.vue';
import PageHeader from '../components/PageHeader.vue';
import SwitchField from '../components/SwitchField.vue';
import { formatDate } from '../lib/format';
import { useForm } from '../lib/form';
import { useResource } from '../lib/resource';
import { can } from '../lib/session';
import { toast } from '../lib/toast';

const announcements = useResource('announcements');
const form = useForm();
const open = ref(false);
const values = reactive({});

function edit(announcement) {
    Object.assign(values, { id: null, title: '', body: '', is_public: true }, announcement);
    form.errors = {};
    form.message = '';
    open.value = true;
}

async function save() {
    if (!(await form.submit(() => announcements.save(values)))) return;
    open.value = false;
    toast.success(values.id ? 'Announcement updated.' : 'Announcement posted.');
    await announcements.load();
}

function remove(announcement) {
    announcements.remove(announcement, {
        title: `Delete "${announcement.title}"?`,
        message: 'The announcement will be removed from the dashboard and the website.',
    });
}

onMounted(announcements.load);
</script>

<template>
    <PageHeader eyebrow="Church" title="Announcements">
        <button v-if="can('records')" type="button" class="btn btn-primary" @click="edit(null)">
            <Icon name="plus" /> Post an announcement
        </button>
    </PageHeader>

    <LoadingNote v-if="!announcements.rows.value" />
    <section v-else-if="!announcements.rows.value.length" class="card">
        <EmptyState
            icon="speakerphone"
            title="No announcements yet"
            :text="
                can('records')
                    ? 'Post news for the church. You choose whether the public can see it.'
                    : 'Nothing has been posted yet.'
            "
        />
    </section>
    <ul v-else class="item-list">
        <li v-for="announcement in announcements.rows.value" :key="announcement.id" class="card item">
            <div class="item-text">
                <div class="eyebrow">{{ formatDate(announcement.posted_on) }}</div>
                <h2 class="card-title">
                    {{ announcement.title }} <AudienceBadge :is-public="announcement.is_public" />
                </h2>
                <p class="item-body">{{ announcement.body }}</p>
            </div>
            <div v-if="can('records')" class="btn-actions">
                <button
                    type="button"
                    class="btn-action"
                    :aria-label="`Edit ${announcement.title}`"
                    @click="edit(announcement)"
                >
                    <Icon name="edit" />
                </button>
                <button
                    type="button"
                    class="btn-action"
                    :aria-label="`Delete ${announcement.title}`"
                    @click="remove(announcement)"
                >
                    <Icon name="trash" />
                </button>
            </div>
        </li>
    </ul>

    <BaseModal :open="open" :title="values.id ? 'Edit announcement' : 'Post an announcement'" @close="open = false">
        <form @submit.prevent="save">
            <div class="modal-body">
                <p v-if="form.message" class="alert alert-danger" role="alert">{{ form.message }}</p>
                <FormField v-model="values.title" label="Title" required maxlength="120" :error="form.errors.title" />
                <FormField
                    v-model="values.body"
                    label="Message"
                    as="textarea"
                    rows="6"
                    required
                    maxlength="3000"
                    :error="form.errors.body"
                />
                <SwitchField
                    v-model="values.is_public"
                    label="Show on the church website"
                    description="When this is off, only signed-in staff can see the announcement."
                />
            </div>
            <footer class="modal-footer">
                <button type="button" class="btn" @click="open = false">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="form.busy">
                    {{ values.id ? 'Save' : 'Post' }}
                </button>
            </footer>
        </form>
    </BaseModal>
</template>
