<script setup>
import { useRoute } from 'vue-router';
import ProjectForm from '@/components/admin/ProjectForm.vue';

const route = useRoute();
</script>

<template>
    <!-- :key recharge le formulaire si on passe d'un projet à un autre -->
    <ProjectForm :key="route.params.projetId" :project-id="route.params.projetId" />
</template>
