<script setup>
import { computed } from 'vue';
import { imageUrl } from '@/utils/images';
import { toPlainText } from '@/utils/text';

const props = defineProps({
    projet: { type: Object, required: true },
    // Niveau du titre selon la page : h2 sur /projets, h3 sur l'accueil
    heading: { type: String, default: 'h3' },
});

const summary = computed(() => toPlainText(props.projet.shortDescription));
</script>

<template>
    <router-link :to="{ name: 'projet', params: { slug: projet.slug ?? projet.id } }" class="s-card project-card">
        <img :src="imageUrl(projet.picture)" :alt="'Aperçu du projet ' + projet.title" loading="lazy">
        <div class="project-card-body">
            <component :is="heading" class="project-card-title">{{ projet.title }}</component>
            <p class="project-card-summary">{{ summary }}</p>
            <ul class="project-card-tags" v-if="projet.tags?.length" aria-label="Technologies">
                <li v-for="tag in projet.tags" :key="tag.id" class="s-chip">{{ tag.name }}</li>
            </ul>
            <span class="project-card-more">Voir le projet →</span>
        </div>
    </router-link>
</template>

<style scoped lang="scss">
.project-card {
    display: flex;
    flex-direction: column;
    overflow: hidden;
    color: var(--s-text);
    text-decoration: none;
    transition: transform .25s ease, border-color .25s ease, box-shadow .25s ease;

    &:hover,
    &:focus-visible {
        transform: translateY(-4px);
        border-color: var(--s-border-strong);
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35);

        .project-card-more {
            color: var(--s-green);
        }
    }

    img {
        display: block;
        width: 100%;
        aspect-ratio: 16 / 10;
        object-fit: cover;
        object-position: top;
        border-bottom: 1px solid var(--s-border);
        background: var(--s-bg);
    }
}

.project-card-body {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 20px 22px 24px;
}

.project-card-title {
    margin: 0;
    font-family: var(--s-font-title);
    font-size: 21px;
    line-height: 1.25;
    font-weight: 700;
}

.project-card-summary {
    flex: 1;
    margin: 0;
    font-size: 15px;
    color: var(--s-faint);
    // Limite à 3 lignes pour garder des cartes de même hauteur
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.project-card-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin: 6px 0 0;
    padding: 0;
    list-style: none;
}

.project-card-more {
    margin-top: 8px;
    font-size: 14px;
    font-weight: 600;
    color: var(--s-blue);
    transition: color .2s;
}

@media (prefers-reduced-motion: reduce) {
    .project-card,
    .project-card:hover {
        transition: none;
        transform: none;
    }
}
</style>
