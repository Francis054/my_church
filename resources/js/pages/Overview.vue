<script setup>
import PageHeader from '../components/PageHeader.vue';
import { roleOf } from '../lib/roles';
import { session } from '../lib/session';
</script>

<template>
    <PageHeader :eyebrow="session.church.name" :title="`Welcome, ${session.user.first_name}`" />
    <section class="card">
        <div class="card-header"><h2 class="card-title">Your account</h2></div>
        <div class="card-body">
            <dl class="datagrid">
                <div>
                    <dt class="datagrid-title">Name</dt>
                    <dd class="datagrid-content">{{ session.user.first_name }} {{ session.user.last_name }}</dd>
                </div>
                <div>
                    <dt class="datagrid-title">Email</dt>
                    <dd class="datagrid-content">{{ session.user.email }}</dd>
                </div>
                <div>
                    <dt class="datagrid-title">Role</dt>
                    <dd class="datagrid-content">{{ roleOf(session.user).label }}</dd>
                </div>
                <div>
                    <dt class="datagrid-title">What you can do</dt>
                    <dd class="datagrid-content">{{ roleOf(session.user).can }}</dd>
                </div>
            </dl>
        </div>
    </section>
</template>
