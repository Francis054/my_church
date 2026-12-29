<script setup>
import { computed, onMounted, ref } from 'vue';
import DataTable from '../../components/DataTable.vue';
import EmptyState from '../../components/EmptyState.vue';
import Icon from '../../components/Icon.vue';
import LoadingNote from '../../components/LoadingNote.vue';
import PageHeader from '../../components/PageHeader.vue';
import { downloadCsv, toCsv } from '../../lib/csv';
import { formatDate, today } from '../../lib/format';
import { useResource } from '../../lib/resource';
import { can } from '../../lib/session';

const COLUMNS = [
    { key: 'full_name', label: 'Name' },
    { key: 'phone_number', label: 'Phone' },
    { key: 'position', label: 'Position' },
    { key: 'place_of_stay', label: 'Lives in' },
    { key: 'joined_on', label: 'Added' },
];

const CSV_COLUMNS = [
    { key: 'first_name', label: 'First name' },
    { key: 'middle_name', label: 'Middle name' },
    { key: 'last_name', label: 'Last name' },
    { key: 'position', label: 'Position' },
    { key: 'phone_number', label: 'Phone' },
    { key: 'email', label: 'Email' },
    { key: 'home_town', label: 'Home town' },
    { key: 'place_of_stay', label: 'Lives in' },
    { key: 'marriage_status', label: 'Marital status' },
    { key: 'spouse_name', label: 'Spouse' },
    { key: 'number_of_children', label: 'Children' },
    { key: 'joined_on', label: 'Added on' },
];

const members = useResource('members');
const search = ref('');
const position = ref('');

const sorted = computed(() => [...members.rows.value].sort((a, b) => a.full_name.localeCompare(b.full_name)));
const positions = computed(() => [...new Set(sorted.value.map((member) => member.position))].sort());

const shown = computed(() => {
    const words = search.value.toLowerCase().trim();
    return sorted.value.filter((member) => {
        const text = [member.full_name, member.phone_number, member.email, member.place_of_stay]
            .join(' ')
            .toLowerCase();
        return text.includes(words) && (!position.value || member.position === position.value);
    });
});

function remove(member) {
    members.remove(member, {
        title: `Delete ${member.full_name}?`,
        message: 'The member is removed from your list. Their past tithes and dues stay in your totals.',
    });
}

onMounted(members.load);
</script>

<template>
    <PageHeader eyebrow="Church" title="Members">
        <button
            v-if="members.rows.value?.length"
            type="button"
            class="btn btn-secondary"
            @click="downloadCsv(`members-${today()}.csv`, toCsv(CSV_COLUMNS, shown))"
        >
            <Icon name="download" /> Download CSV
        </button>
        <RouterLink v-if="can('records')" class="btn btn-primary" to="/app/members/new"
            ><Icon name="plus" /> Add member</RouterLink
        >
    </PageHeader>

    <section class="card">
        <LoadingNote v-if="!members.rows.value" />
        <EmptyState
            v-else-if="!members.rows.value.length"
            icon="users"
            title="No members yet"
            :text="
                can('records')
                    ? 'Add your first member to start your list.'
                    : 'The secretary has not added any members yet.'
            "
        >
            <RouterLink v-if="can('records')" class="btn btn-primary" to="/app/members/new">Add member</RouterLink>
        </EmptyState>
        <template v-else>
            <div class="toolbar">
                <div class="input-icon toolbar-grow">
                    <span class="input-icon-addon"><Icon name="search" /></span>
                    <input
                        v-model="search"
                        type="search"
                        class="form-control"
                        placeholder="Search by name, phone, email or town"
                        aria-label="Search members"
                    />
                </div>
                <select v-model="position" class="form-select toolbar-select" aria-label="Filter by position">
                    <option value="">All positions</option>
                    <option v-for="name in positions" :key="name">{{ name }}</option>
                </select>
                <p class="toolbar-count" role="status">{{ shown.length }} of {{ sorted.length }}</p>
            </div>
            <EmptyState
                v-if="!shown.length"
                icon="search"
                title="No members match"
                text="Try a different search or position."
            />
            <DataTable v-else caption="Members" :columns="COLUMNS" :rows="shown">
                <template #full_name="{ row }">
                    <RouterLink class="table-link" :to="`/app/members/${row.id}`">{{ row.full_name }}</RouterLink>
                </template>
                <template #position="{ row }">
                    <span class="badge" :class="{ 'badge-indigo': row.position !== 'Member' }">{{ row.position }}</span>
                </template>
                <template #joined_on="{ row }">{{ formatDate(row.joined_on) }}</template>
                <template v-if="can('records')" #actions="{ row }">
                    <RouterLink
                        class="btn-action"
                        :to="`/app/members/${row.id}/edit`"
                        :aria-label="`Edit ${row.full_name}`"
                    >
                        <Icon name="edit" />
                    </RouterLink>
                    <button
                        type="button"
                        class="btn-action"
                        :aria-label="`Delete ${row.full_name}`"
                        @click="remove(row)"
                    >
                        <Icon name="trash" />
                    </button>
                </template>
            </DataTable>
        </template>
    </section>
</template>
