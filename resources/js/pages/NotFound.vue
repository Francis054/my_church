<script setup>
import Icon from '../components/Icon.vue';
import StandaloneLayout from '../layouts/StandaloneLayout.vue';
</script>

<template>
    <StandaloneLayout>
        <div class="standalone-message">
            <div class="standalone-icon"><Icon name="alert-triangle" /></div>
            <div class="eyebrow">Error 404</div>
            <h1 class="page-title">Page not found</h1>
            <p>The page you asked for does not exist, or it has moved.</p>
            <div class="standalone-actions">
                <RouterLink class="btn btn-primary" to="/">Go to the home page</RouterLink>
            </div>
        </div>
    </StandaloneLayout>
</template>
