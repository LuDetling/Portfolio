<script setup>
import { ref, computed, onMounted } from 'vue';
import { VITE_API_URL } from '@/config';
import { imageUrl } from '@/utils/images';
import { fetchAllProjects } from '@/utils/projects';
import LoadingButton from '@/components/LoadingButton.vue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import { useCookies } from 'vue3-cookies';
const { cookies } = useCookies();

const projets = ref([]);
const loading = ref(true);
const loadError = ref(null);
const actionError = ref(null);
const deletingId = ref(null);
const confirmDialog = ref(null);

const countLabel = computed(() => `${projets.value.length} projet${projets.value.length > 1 ? 's' : ''}`);

onMounted(async () => {
    try {
        projets.value = await fetchAllProjects();
    } catch (error) {
        console.error(error);
        loadError.value = 'Impossible de charger les projets.';
    } finally {
        loading.value = false;
    }
});

const deleteProject = async (projet) => {
    const ok = await confirmDialog.value.ask(
        `Supprimer « ${projet.title} » ?`,
        'Le projet et toutes ses images seront supprimés définitivement.'
    );
    if (!ok) return;

    deletingId.value = projet.id;
    actionError.value = null;
    try {
        const response = await fetch(VITE_API_URL + '/project/' + projet.id, {
            method: 'DELETE',
            headers: { Authorization: 'Bearer ' + cookies.get('token') },
        });
        if (!response.ok) throw new Error('Suppression refusée (' + response.status + ')');
        projets.value = projets.value.filter((p) => p.id !== projet.id);
    } catch (error) {
        console.error(error);
        actionError.value = `« ${projet.title} » n’a pas pu être supprimé. Réessayez.`;
    } finally {
        deletingId.value = null;
    }
};
</script>

<template>
    <section class="s-card admin-panel" aria-labelledby="admin-projects-title">
        <div class="panel-head">
            <div>
                <h2 id="admin-projects-title" class="panel-title">Projets</h2>
                <p class="panel-count" v-if="!loading && !loadError">{{ countLabel }}</p>
            </div>
            <router-link to="/admin/projets/create" class="s-btn s-btn-primary s-btn-sm">
                <font-awesome-icon :icon="['fas', 'plus']" /> Ajouter un projet
            </router-link>
        </div>

        <p v-if="actionError" role="alert" class="s-alert panel-alert">{{ actionError }}</p>

        <div v-if="loading" class="panel-state">
            <span class="loading loading-spinner loading-md" aria-label="Chargement des projets"></span>
        </div>
        <p v-else-if="loadError" class="panel-state">{{ loadError }}</p>
        <p v-else-if="!projets.length" class="panel-state">Aucun projet pour le moment.</p>

        <ul v-else class="project-rows">
            <li v-for="projet in projets" :key="projet.id" class="project-row">
                <router-link :to="'/projets/' + projet.id" class="project-main" :title="'Voir « ' + projet.title + ' » sur le site'">
                    <img :src="imageUrl(projet.picture)" alt="" loading="lazy">
                    <span class="project-title">{{ projet.title }}</span>
                </router-link>
                <ul class="project-tags" aria-label="Technologies">
                    <li v-for="tag in projet.tags" :key="tag.id" class="s-chip">{{ tag.name }}</li>
                </ul>
                <div class="project-actions">
                    <router-link :to="{ name: 'adminProjetsUpdate', params: { projetId: projet.id } }"
                        class="s-icon-btn" :aria-label="'Modifier ' + projet.title" title="Modifier">
                        <font-awesome-icon :icon="['fas', 'pen-to-square']" />
                    </router-link>
                    <LoadingButton type="button" class="s-icon-btn danger" :loading="deletingId === projet.id"
                        :aria-label="'Supprimer ' + projet.title" title="Supprimer" @click="deleteProject(projet)">
                        <font-awesome-icon :icon="['fas', 'trash']" />
                    </LoadingButton>
                </div>
            </li>
        </ul>

        <ConfirmDialog ref="confirmDialog" />
    </section>
</template>

<style scoped lang="scss">
.admin-panel {
    padding: 24px;
    min-width: 0;
}

.panel-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 20px;
}

.panel-title {
    margin: 0;
    font-family: var(--s-font-title);
    font-size: 22px;
    font-weight: 700;
}

.panel-count {
    margin: 2px 0 0;
    font-family: var(--s-font-mono);
    font-size: 13px;
    color: var(--s-faint);
}

.panel-alert {
    margin-bottom: 16px;
}

.panel-state {
    display: flex;
    justify-content: center;
    margin: 0;
    padding: 40px 0;
    color: var(--s-faint);
}

.project-rows {
    margin: 0;
    padding: 0;
    list-style: none;
}

.project-row {
    display: grid;
    grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr) auto;
    align-items: center;
    gap: 20px;
    padding: 14px 0;
    border-top: 1px solid var(--s-border);
}

.project-main {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
    color: var(--s-text);
    text-decoration: none;

    img {
        flex-shrink: 0;
        width: 72px;
        height: 46px;
        border-radius: 8px;
        object-fit: cover;
        object-position: top;
        border: 1px solid var(--s-border);
        background: var(--s-bg);
    }

    &:hover .project-title {
        color: var(--s-green);
    }
}

.project-title {
    font-weight: 600;
    line-height: 1.35;
    transition: color .2s;
}

.project-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.project-actions {
    display: flex;
    gap: 8px;
}

@media (max-width: 767px) {
    .admin-panel {
        padding: 18px;
    }

    .project-row {
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 12px;
    }

    .project-tags {
        grid-column: 1 / -1;
        grid-row: 2;
    }
}
</style>
