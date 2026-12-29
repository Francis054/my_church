<script setup>
import ThemeToggle from '../components/ThemeToggle.vue';
</script>

<!-- Pages outside the dashboard: sign in, register, errors. -->
<template>
    <div class="standalone-layout">
        <div class="standalone-corner"><ThemeToggle /></div>
        <slot name="above" />
        <main class="card standalone-card">
            <div class="card-body"><slot /></div>
        </main>
        <slot name="below" />
    </div>
</template>
