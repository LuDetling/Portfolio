<script setup>
import { ref, computed, watch } from 'vue';
import { useRoute } from 'vue-router'
import { VITE_API_URL } from '@/config';
import { imageUrl } from '@/utils/images';
import { sanitizeContent } from '@/utils/sanitize';
import { toPlainText } from '@/utils/text';
import { fetchAllProjects } from '@/utils/projects';
import { useAuthStore } from '@/stores/auth';
import { Swiper, SwiperSlide } from 'swiper/vue';
import { Navigation } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/navigation';

const modules = [Navigation];
// Recalcule les largeurs des slides une fois les images chargées (slidesPerView: 'auto')
const swiperInstance = ref(null);

const authStore = useAuthStore();
const route = useRoute()

const projet = ref(null);
const allProjects = ref([]);
const loading = ref(true);
const notFound = ref(false);

const summary = computed(() => toPlainText(projet.value?.shortDescription));
const content = computed(() => sanitizeContent(projet.value?.description));
const hasLink = computed(() => projet.value?.link && projet.value.link !== 'null');

// Projet suivant dans la liste (on revient au premier après le dernier)
const nextProject = computed(() => {
    const list = allProjects.value;
    if (list.length < 2 || !projet.value) return null;
    const index = list.findIndex((p) => p.id === projet.value.id);
    return list[(index + 1) % list.length];
});

const fetchProjet = async (id) => {
    loading.value = true;
    notFound.value = false;
    try {
        const response = await fetch(VITE_API_URL + '/project/' + id);
        if (!response.ok) throw new Error('Pas de projet trouvé')
        projet.value = await response.json();
        document.title = `${projet.value.title} — Lucas Detling`;
    } catch (error) {
        console.error(error);
        projet.value = null;
        notFound.value = true;
    } finally {
        loading.value = false;
    }
}

// La même vue est réutilisée quand on clique sur « Projet suivant » : on recharge à chaque changement d'id
watch(() => route.params.projetId, (id) => { if (id) fetchProjet(id); }, { immediate: true });

fetchAllProjects()
    .then((list) => { allProjects.value = list; })
    .catch((error) => console.error(error));
</script>

<template>
    <main class="site-page">
        <div v-if="loading && !projet" class="s-container project-state">
            <span class="loading loading-spinner loading-lg" aria-label="Chargement du projet"></span>
        </div>

        <div v-else-if="notFound" class="s-container project-state">
            <p>Ce projet n’existe pas ou plus.</p>
            <router-link to="/projets" class="s-btn s-btn-ghost">← Tous les projets</router-link>
        </div>

        <template v-else-if="projet">
            <section class="s-container project-hero">
                <nav class="s-breadcrumb" aria-label="Fil d’Ariane">
                    <router-link to="/">accueil</router-link><span class="sep">/</span>
                    <router-link to="/projets">projets</router-link><span class="sep">/</span>
                    <span class="current">{{ projet.title }}</span>
                </nav>

                <div class="project-hero-grid">
                    <div class="project-hero-text">
                        <h1 class="s-h1 project-title">{{ projet.title }}</h1>
                        <p v-if="summary" class="s-lead">{{ summary }}</p>
                        <ul class="project-tags" v-if="projet.tags?.length" aria-label="Technologies">
                            <li v-for="tag in projet.tags" :key="tag.id" class="s-chip">{{ tag.name }}</li>
                        </ul>
                        <div class="project-actions">
                            <a v-if="hasLink" :href="projet.link" target="_blank" rel="noopener"
                                class="s-btn s-btn-primary">Visiter le site ↗</a>
                            <router-link to="/projets" class="s-btn s-btn-ghost">← Tous les projets</router-link>
                            <router-link v-if="authStore.user" :to="'/admin/projets/' + projet.id"
                                class="s-btn s-btn-ghost">Modifier</router-link>
                        </div>
                    </div>
                    <img :src="imageUrl(projet.picture)" :alt="'Aperçu du projet ' + projet.title"
                        class="project-cover">
                </div>
            </section>

            <section v-if="content" class="s-container project-section">
                <p class="s-eyebrow">Le projet</p>
                <div class="project-content" v-html="content"></div>
            </section>

            <section v-if="projet.images?.length" class="s-container project-section">
                <div class="s-section-head">
                    <div>
                        <p class="s-eyebrow">Captures</p>
                        <h2 class="s-h2">Aperçu du site</h2>
                    </div>
                    <div class="carousel-nav" v-if="projet.images.length > 1">
                        <button type="button" class="carousel-btn swiper-btn-prev" aria-label="Image précédente">‹</button>
                        <button type="button" class="carousel-btn swiper-btn-next" aria-label="Image suivante">›</button>
                    </div>
                </div>

                <!-- Chaque slide prend la largeur de son image (même hauteur pour toutes) -->
                <swiper :key="projet.id" :modules="modules" slides-per-view="auto" :space-between="20" rewind
                    grab-cursor :navigation="{ prevEl: '.swiper-btn-prev', nextEl: '.swiper-btn-next' }"
                    @swiper="(s) => (swiperInstance = s)" class="project-swiper">
                    <swiper-slide v-for="(image, index) in projet.images" :key="image.id ?? index"
                        class="project-slide">
                        <img :src="imageUrl(image.path)" :alt="projet.title + ' — capture ' + (index + 1)"
                            @load="swiperInstance?.update()">
                    </swiper-slide>
                </swiper>
            </section>

            <section v-if="nextProject" class="s-container project-section">
                <router-link :to="{ name: 'projet', params: { projetId: nextProject.id } }"
                    class="s-card next-project">
                    <div>
                        <p class="s-eyebrow">Projet suivant</p>
                        <p class="next-project-title">{{ nextProject.title }}</p>
                    </div>
                    <span class="next-project-arrow" aria-hidden="true">→</span>
                </router-link>
            </section>
        </template>
    </main>
</template>

<style lang="scss" scoped>
.project-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
    padding-top: 120px;
    padding-bottom: 120px;
    color: var(--s-faint);
}

.project-hero {
    padding-top: 56px;
    padding-bottom: 48px;
}

.project-hero-grid {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 48px;
}

.project-hero-text {
    flex: 1 1 440px;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.project-title {
    font-size: clamp(40px, 6vw, 64px);
    overflow-wrap: anywhere;
}

.project-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.project-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 8px;
}

.project-cover {
    flex: 1 1 440px;
    min-width: 0;
    width: 100%;
    max-width: 100%;
    aspect-ratio: 16 / 10;
    object-fit: cover;
    object-position: top;
    border-radius: 16px;
    border: 1px solid var(--s-border);
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
}

.project-section {
    padding-top: 48px;
    padding-bottom: 48px;
}

// Contenu HTML de l'éditeur : on lui applique la typographie du site
.project-content {
    max-width: 760px;
    font-size: 17px;
    line-height: 1.75;
    color: var(--s-text-soft);

    :deep(p) {
        margin: 0 0 16px;
    }

    :deep(h1),
    :deep(h2),
    :deep(h3),
    :deep(h4) {
        margin: 32px 0 12px;
        font-family: var(--s-font-title);
        font-weight: 700;
        line-height: 1.25;
        color: var(--s-text);
    }

    :deep(h1),
    :deep(h2) {
        font-size: 26px;
    }

    :deep(h3),
    :deep(h4) {
        font-size: 20px;
    }

    :deep(ul),
    :deep(ol) {
        margin: 0 0 16px;
        padding-left: 24px;
    }

    :deep(ul) {
        list-style: disc;
    }

    :deep(ol) {
        list-style: decimal;
    }

    :deep(li) {
        margin-bottom: 6px;
    }

    :deep(li::marker) {
        color: var(--s-green);
    }

    :deep(strong) {
        color: var(--s-text);
    }

    :deep(a) {
        color: var(--s-blue);
        text-decoration: underline;
    }

    // Quill ajoute des <p><br></p> vides entre les blocs
    :deep(p:has(> br:only-child)) {
        display: none;
    }
}

.carousel-nav {
    display: flex;
    gap: 10px;
}

.carousel-btn {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: 1px solid var(--s-border-strong);
    background: transparent;
    color: var(--s-text);
    font-size: 24px;
    line-height: 1;
    cursor: pointer;
    transition: border-color .2s, color .2s;

    &:hover {
        border-color: var(--s-green);
        color: var(--s-green);
    }

    &.swiper-button-disabled {
        opacity: .3;
        cursor: default;
    }
}

// Laisse de la place à l'ombre et au léger soulèvement au survol
.project-swiper {
    padding: 8px 4px 32px;
}

// Même hauteur pour toutes les images, largeur selon leur format (paysage ou capture mobile)
.project-slide {
    width: auto;
    max-width: 100%;

    img {
        display: block;
        height: 380px;
        width: auto;
        max-width: 100%;
        object-fit: cover;
        border-radius: 12px;
        border: 1px solid var(--s-border);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.45);
        user-select: none;
        transition: transform .3s ease, box-shadow .3s ease;
    }

    &:hover img {
        transform: translateY(-4px);
        box-shadow: 0 16px 40px rgba(0, 0, 0, 0.55);
    }

    @media (max-width: 767px) {
        img {
            height: 280px;
        }
    }
}

.next-project {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    padding: 32px 36px;
    color: var(--s-text);
    text-decoration: none;
    transition: border-color .25s;

    .s-eyebrow {
        margin-bottom: 4px;
    }

    &:hover {
        border-color: var(--s-green);

        .next-project-arrow {
            transform: translateX(4px);
        }
    }
}

.next-project-title {
    margin: 0;
    font-family: var(--s-font-title);
    font-size: clamp(24px, 3vw, 32px);
    font-weight: 700;
    line-height: 1.2;
}

.next-project-arrow {
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 56px;
    height: 56px;
    border-radius: 50%;
    background: var(--s-green);
    color: var(--s-bg);
    font-size: 24px;
    font-weight: 700;
    transition: transform .25s;
}

@media (max-width: 767px) {
    .project-hero {
        padding-top: 32px;
    }

    .next-project {
        padding: 24px;
    }
}

@media (prefers-reduced-motion: reduce) {

    .project-slide img,
    .project-slide:hover img,
    .next-project-arrow {
        transition: none;
        transform: none;
    }
}
</style>
