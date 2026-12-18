<script setup>
import { ref, watch, onMounted, onBeforeUnmount } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const route = useRoute();
const open = ref(false);

// Referme le menu mobile à chaque changement de page / d'ancre
watch(() => route.fullPath, () => { open.value = false; });

const links = [
    { label: 'À propos', to: '/#about', section: 'about' },
    { label: 'Projets', to: '/projets', section: 'projets' },
    { label: 'Parcours', to: '/#parcours', section: 'parcours' },
];

// Sur l'accueil, la section visible à l'écran (suivie au défilement) met son lien en vert
const SECTIONS = ['about', 'projets', 'parcours', 'contact'];
const currentSection = ref(null);
let frame = null;

const updateSection = () => {
    frame = null;
    if (route.path !== '/') { currentSection.value = null; return; }
    const line = window.innerHeight * 0.4;
    // (seulement après avoir défilé : au chargement, la page n'est pas encore remplie)
    const atBottom = window.scrollY > 0
        && window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
    let found = 'about'; // en haut de l'accueil : la présentation
    for (const id of SECTIONS) {
        const el = document.getElementById(id);
        if (el && el.getBoundingClientRect().top <= line) found = id;
    }
    currentSection.value = atBottom ? 'contact' : found;
};
const onScroll = () => { frame ??= requestAnimationFrame(updateSection); };

onMounted(() => {
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    updateSection();
});
onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    window.removeEventListener('resize', onScroll);
});

// Après un clic sur une ancre (défilement en cours), on se fie d'abord à l'ancre demandée
watch(() => route.fullPath, () => {
    currentSection.value = route.path === '/' ? (route.hash.slice(1) || null) : null;
    setTimeout(updateSection, 700);
});

const isActive = (link) => (route.path === '/'
    ? currentSection.value === link.section
    : link.section === 'projets' && route.path.startsWith('/projets'));
</script>

<template>
    <header class="s-header">
        <nav class="s-container s-header-inner" aria-label="Navigation principale">
            <router-link to="/" class="s-logo"><span>~/</span>lucas.detling</router-link>

            <button type="button" class="s-burger" :aria-expanded="open" aria-controls="s-menu"
                :aria-label="open ? 'Fermer le menu' : 'Ouvrir le menu'" @click="open = !open">
                <font-awesome-icon :icon="['fas', 'bars']" />
            </button>

            <div id="s-menu" class="s-menu" :class="{ open }">
                <router-link v-for="link in links" :key="link.to" :to="link.to" class="s-nav-link"
                    :class="{ active: isActive(link) }" :aria-current="isActive(link) ? 'location' : undefined">
                    {{ link.label }}
                </router-link>
                <template v-if="auth.user">
                    <router-link to="/admin" class="s-nav-link">Admin</router-link>
                    <button type="button" class="s-nav-link s-logout" @click="auth.logout()">Déconnexion</button>
                </template>
                <router-link to="/#contact" class="s-nav-cta" :class="{ active: currentSection === 'contact' }">Me contacter</router-link>
            </div>
        </nav>
    </header>
</template>

<style scoped lang="scss">
.s-header {
    position: sticky;
    top: 0;
    z-index: 100;
    background: rgba(11, 16, 32, 0.85);
    backdrop-filter: blur(10px);
    border-bottom: 1px solid var(--s-border);
}

.s-header-inner {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding-top: 14px;
    padding-bottom: 14px;
}

.s-logo {
    font-family: var(--s-font-mono);
    font-weight: 600;
    color: var(--s-text);
    text-decoration: none;

    span {
        color: var(--s-green);
    }
}

.s-menu {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 28px;
    font-size: 15px;
}

.s-nav-link {
    color: var(--s-text-soft);
    text-decoration: none;
    background: none;
    border: 0;
    font: inherit;
    cursor: pointer;
    padding: 0;
    transition: color .2s;

    &:hover,
    &.active {
        color: var(--s-green);
    }
}

.s-nav-cta {
    padding: 10px 18px;
    border: 1px solid var(--s-green);
    border-radius: 8px;
    color: var(--s-green);
    font-weight: 600;
    text-decoration: none;
    transition: background-color .2s, color .2s;

    &:hover,
    &.active {
        background: var(--s-green);
        color: var(--s-bg);
    }
}

.s-burger {
    display: none;
    width: 44px;
    height: 44px;
    border-radius: 8px;
    border: 1px solid var(--s-border-strong);
    background: transparent;
    color: var(--s-text);
    font-size: 18px;
    cursor: pointer;
}

@media (max-width: 767px) {
    .s-burger {
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .s-menu {
        display: none;
        width: 100%;
        flex-direction: column;
        align-items: stretch;
        gap: 4px;
        padding: 8px 0 12px;

        &.open {
            display: flex;
        }
    }

    .s-nav-link {
        padding: 12px 4px;
        text-align: left;
    }

    .s-nav-cta {
        margin-top: 8px;
        text-align: center;
    }
}
</style>
