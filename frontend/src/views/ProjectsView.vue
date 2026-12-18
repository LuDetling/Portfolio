<script setup>
import { ref, computed, onMounted } from 'vue';
import ProjectCard from '@/components/ProjectCard.vue';
import { fetchAllProjects } from '@/utils/projects';

const projets = ref([]);
const loading = ref(true);
const error = ref(false);
const activeTag = ref(null);

onMounted(async () => {
    try {
        projets.value = await fetchAllProjects();
    } catch (e) {
        console.error(e);
        error.value = true;
    } finally {
        loading.value = false;
    }
});

// Technos présentes dans les projets, de la plus utilisée à la moins utilisée
const tags = computed(() => {
    const counts = new Map();
    for (const projet of projets.value) {
        for (const tag of projet.tags ?? []) {
            counts.set(tag.name, (counts.get(tag.name) ?? 0) + 1);
        }
    }
    return [...counts.entries()]
        .sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0], 'fr'))
        .map(([name]) => name);
});

const filtered = computed(() => activeTag.value
    ? projets.value.filter((p) => p.tags?.some((t) => t.name === activeTag.value))
    : projets.value);

const countLabel = computed(() => `${filtered.value.length} projet${filtered.value.length > 1 ? 's' : ''}`);
</script>

<template>
    <main class="site-page">
        <section class="s-container projects-page">
            <nav class="s-breadcrumb" aria-label="Fil d’Ariane">
                <router-link to="/">accueil</router-link><span class="sep">/</span><span class="current">projets</span>
            </nav>

            <h1 class="s-h1">Projets</h1>
            <p class="s-lead projects-intro">
                Sites institutionnels, e-commerce, applications Symfony et Vue.js : une sélection de ce que j’ai conçu
                et développé.
            </p>

            <div v-if="loading" class="projects-state">
                <span class="loading loading-spinner loading-lg" aria-label="Chargement des projets"></span>
            </div>
            <p v-else-if="error" class="projects-state">Les projets n’ont pas pu être chargés pour le moment.</p>

            <template v-else>
                <div class="projects-toolbar">
                    <p class="projects-count" aria-live="polite">{{ countLabel }}</p>
                    <div class="projects-filters" role="group" aria-label="Filtrer par technologie">
                        <button type="button" class="filter-chip" :class="{ active: !activeTag }"
                            :aria-pressed="!activeTag" @click="activeTag = null">Tous</button>
                        <button v-for="tag in tags" :key="tag" type="button" class="filter-chip"
                            :class="{ active: activeTag === tag }" :aria-pressed="activeTag === tag"
                            @click="activeTag = activeTag === tag ? null : tag">{{ tag }}</button>
                    </div>
                </div>

                <div class="projects-grid">
                    <ProjectCard v-for="projet in filtered" :key="projet.id" :projet="projet" heading="h2" />
                </div>
            </template>
        </section>
    </main>
</template>

<style scoped lang="scss">
.projects-page {
    padding-top: 56px;
    padding-bottom: 96px;
}

.projects-intro {
    max-width: 640px;
    margin-top: 20px;
}

.projects-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin: 48px 0 28px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--s-border);
}

.projects-count {
    margin: 0;
    font-family: var(--s-font-mono);
    font-size: 14px;
    color: var(--s-faint);
}

.projects-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.filter-chip {
    min-height: 36px;
    padding: 0 14px;
    border-radius: 999px;
    border: 1px solid var(--s-border-strong);
    background: transparent;
    color: var(--s-text-soft);
    font-family: var(--s-font-mono);
    font-size: 13px;
    cursor: pointer;
    transition: border-color .2s, color .2s, background-color .2s;

    &:hover {
        border-color: var(--s-green);
        color: var(--s-green);
    }

    &.active {
        background: var(--s-green);
        border-color: var(--s-green);
        color: var(--s-bg);
        font-weight: 600;
    }
}

.projects-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(320px, 100%), 1fr));
    gap: 28px;
}

.projects-state {
    display: flex;
    justify-content: center;
    padding: 64px 0;
    color: var(--s-faint);
}
</style>
