<script setup>
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const route = useRoute();
const open = ref(false);

// Referme le menu mobile à chaque changement de page / d'ancre
watch(() => route.fullPath, () => { open.value = false; });

const links = [
    { label: 'À propos', to: '/#about' },
    { label: 'Projets', to: '/projets' },
    { label: 'Parcours', to: '/#parcours' },
];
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
                    :class="{ active: link.to === '/projets' && route.path.startsWith('/projets') }">
                    {{ link.label }}
                </router-link>
                <template v-if="auth.user">
                    <router-link to="/admin" class="s-nav-link">Admin</router-link>
                    <button type="button" class="s-nav-link s-logout" @click="auth.logout()">Déconnexion</button>
                </template>
                <router-link to="/#contact" class="s-nav-cta">Me contacter</router-link>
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

    &:hover {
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
