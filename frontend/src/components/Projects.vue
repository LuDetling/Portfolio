<script setup>
import { ref, onMounted } from 'vue'
import ProjectCard from './ProjectCard.vue';
import { fetchRecentProjects } from '@/utils/projects';

const projets = ref([]);
const loading = ref(true);
const error = ref(false);

onMounted(async () => {
    try {
        projets.value = await fetchRecentProjects();
    } catch (e) {
        console.error(e);
        error.value = true;
    } finally {
        loading.value = false;
    }
})
</script>

<template>
    <section id="projets" class="s-container s-section">
        <div class="s-section-head">
            <div>
                <p class="s-eyebrow">01 — Projets</p>
                <h2 class="s-h2">Projets récents</h2>
            </div>
            <router-link to="/projets" class="s-link">Tous les projets →</router-link>
        </div>

        <div v-if="loading" class="projects-state">
            <span class="loading loading-spinner loading-lg" aria-label="Chargement des projets"></span>
        </div>
        <p v-else-if="error" class="projects-state">Les projets n’ont pas pu être chargés pour le moment.</p>
        <div v-else class="projects-grid">
            <ProjectCard v-for="projet in projets" :key="projet.id" :projet="projet" heading="h3" />
        </div>
    </section>
</template>

<style scoped lang="scss">
.projects-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(320px, 100%), 1fr));
    gap: 28px;
}

.projects-state {
    display: flex;
    justify-content: center;
    padding: 48px 0;
    color: var(--s-faint);
}
</style>
