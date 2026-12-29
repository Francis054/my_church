<script setup>
import { computed, onMounted, ref } from 'vue';
import GivingChart from '../components/GivingChart.vue';
import LoadingNote from '../components/LoadingNote.vue';
import PageHeader from '../components/PageHeader.vue';
import StatTile from '../components/StatTile.vue';
import { api } from '../lib/api';
import { formatDate, formatLongDate, formatTime, today } from '../lib/format';
import { formatMoney, sumMoney } from '../lib/money';
import { session } from '../lib/session';

const summary = ref(null);
const members = ref([]);
const events = ref([]);

// The server leaves `giving` out for a secretary, so the money never reaches the page.
const giving = computed(() => summary.value.giving);
const newest = computed(() => [...members.value].sort((a, b) => b.id - a.id).slice(0, 5));
const comingUp = computed(() =>
    events.value
        .filter((event) => event.starts_at >= today())
        .sort((a, b) => a.starts_at.localeCompare(b.starts_at))
        .slice(0, 3),
);

onMounted(async () => {
    [summary.value, members.value, events.value] = await Promise.all([
        api.get('summary'),
        api.get('members'),
        api.get('events'),
    ]);
});
</script>

<template>
    <PageHeader :eyebrow="session.church.name" :title="`Welcome, ${session.user.first_name}`" />
    <LoadingNote v-if="!summary" />
    <div v-else class="stack">
        <div class="stat-grid">
            <StatTile label="Members" :value="summary.members" />
            <StatTile label="Added this month" :value="summary.new_members_this_month" />
            <template v-if="giving">
                <StatTile :label="`Tithes in ${giving.year}`" :value="formatMoney(sumMoney(giving.tithes))" />
                <StatTile :label="`Dues in ${giving.year}`" :value="formatMoney(sumMoney(giving.dues))" />
            </template>
        </div>

        <section v-if="giving" class="card">
            <div class="card-header">
                <h2 class="card-title">Giving by month</h2>
                <p class="card-subtitle">{{ giving.year }}, in Ghana cedis</p>
            </div>
            <div class="card-body">
                <GivingChart :year="giving.year" :tithes="giving.tithes" :dues="giving.dues" />
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Coming up</h2>
                <div class="card-actions">
                    <RouterLink class="btn btn-secondary btn-sm" to="/app/events">All events</RouterLink>
                </div>
            </div>
            <p v-if="!comingUp.length" class="card-body card-subtitle">No events are planned.</p>
            <ul v-else class="simple-list">
                <li v-for="event in comingUp" :key="event.id">
                    <strong>{{ event.title }}</strong>
                    <span class="badge" :class="{ 'badge-mint': event.is_public }">{{
                        event.is_public ? 'Public' : 'Staff only'
                    }}</span>
                    <span class="simple-list-end"
                        >{{ formatLongDate(event.starts_at) }}, {{ formatTime(event.starts_at) }}</span
                    >
                </li>
            </ul>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Newest members</h2>
                <div class="card-actions">
                    <RouterLink class="btn btn-secondary btn-sm" to="/app/members">All members</RouterLink>
                </div>
            </div>
            <p v-if="!newest.length" class="card-body card-subtitle">No members yet.</p>
            <ul v-else class="simple-list">
                <li v-for="member in newest" :key="member.id">
                    <RouterLink class="table-link" :to="`/app/members/${member.id}`">{{ member.full_name }}</RouterLink>
                    <span class="badge">{{ member.position }}</span>
                    <span class="simple-list-end">Added {{ formatDate(member.joined_on) }}</span>
                </li>
            </ul>
        </section>
    </div>
</template>
