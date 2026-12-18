<script setup>
import { VITE_API_URL } from '@/config';
import { nextTick, ref } from 'vue';
import LoadingButton from '@/components/LoadingButton.vue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';

import { useCookies } from 'vue3-cookies';
const { cookies } = useCookies();

// Liste des tags partagée avec le parent (formulaire projet) : <TagsList v-model:tags="allTags" />
const tags = defineModel('tags', { type: Array, default: () => [] });
const actionError = ref(null);
const confirmDialog = ref(null);

// --- Suppression ---
const deletingId = ref(null);

const deleteTag = async (tag) => {
    const ok = await confirmDialog.value.ask(
        `Supprimer le tag « ${tag.name} » ?`,
        'Il sera retiré de tous les projets qui l’utilisent.'
    );
    if (!ok) return;

    deletingId.value = tag.id;
    actionError.value = null;
    try {
        const response = await fetch(VITE_API_URL + '/tags/' + tag.id, {
            method: 'DELETE',
            headers: { Authorization: 'Bearer ' + cookies.get('token') },
        });
        if (!response.ok) throw new Error('Suppression refusée (' + response.status + ')');
        tags.value = tags.value.filter((t) => t.id !== tag.id);
    } catch (error) {
        console.error(error);
        actionError.value = `Le tag « ${tag.name} » n’a pas pu être supprimé.`;
    } finally {
        deletingId.value = null;
    }
}

// --- Modale ajout / modification ---
const modal = ref(null);
const nameInput = ref(null);
const editingTag = ref(null); // null = création
const name = ref('');
const saving = ref(false);
const saveError = ref(null);

const openModal = async (tag = null) => {
    editingTag.value = tag;
    name.value = tag ? tag.name : '';
    saveError.value = null;
    modal.value.showModal();
    await nextTick();
    nameInput.value?.focus();
}

const closeModal = () => modal.value.close();

const saveTag = async () => {
    if (!name.value.trim()) {
        saveError.value = 'Le nom est obligatoire.';
        return;
    }

    saving.value = true;
    saveError.value = null;
    const isEdit = !!editingTag.value;
    try {
        const response = await fetch(
            VITE_API_URL + (isEdit ? '/tags/' + editingTag.value.id : '/tags/create'),
            {
                method: isEdit ? 'PUT' : 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Authorization: 'Bearer ' + cookies.get('token'),
                },
                body: JSON.stringify({ name: name.value.trim() }),
            }
        );

        if (!response.ok) {
            saveError.value = 'Erreur lors de l’enregistrement du tag.';
            return;
        }

        const saved = await response.json();
        if (isEdit) {
            tags.value = tags.value.map((tag) => (tag.id === saved.id ? saved : tag));
        } else {
            tags.value.push(saved);
        }
        closeModal();
    } catch (error) {
        console.error(error);
        saveError.value = 'Erreur réseau, réessayez.';
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="tags-manager">
        <p v-if="actionError" role="alert" class="s-alert panel-alert">{{ actionError }}</p>
        <p v-if="!tags.length" class="tags-empty">Aucun tag pour le moment.</p>

        <ul v-else class="tag-rows">
            <li v-for="tag in tags" :key="tag.id" class="tag-row">
                <span class="s-chip">{{ tag.name }}</span>
                <div class="tag-actions">
                    <button type="button" class="s-icon-btn" :aria-label="'Modifier ' + tag.name" title="Modifier"
                        @click="openModal(tag)">
                        <font-awesome-icon :icon="['fas', 'pen-to-square']" />
                    </button>
                    <LoadingButton type="button" class="s-icon-btn danger" :loading="deletingId === tag.id"
                        :aria-label="'Supprimer ' + tag.name" title="Supprimer" @click="deleteTag(tag)">
                        <font-awesome-icon :icon="['fas', 'trash']" />
                    </LoadingButton>
                </div>
            </li>
        </ul>

        <dialog ref="modal" class="s-dialog" @click.self="closeModal">
            <form class="s-dialog-box" @submit.prevent="saveTag">
                <h2 class="s-dialog-title">{{ editingTag ? 'Modifier le tag' : 'Ajouter un tag' }}</h2>
                <div class="s-field tag-field">
                    <label for="tag-name">Nom</label>
                    <input id="tag-name" ref="nameInput" v-model="name" type="text" class="s-input" maxlength="255"
                        placeholder="ex. Symfony" />
                </div>
                <p v-if="saveError" role="alert" class="s-error">{{ saveError }}</p>
                <div class="s-dialog-actions">
                    <button type="button" class="s-btn s-btn-ghost" @click="closeModal">Annuler</button>
                    <LoadingButton type="submit" :loading="saving" class="s-btn s-btn-primary">
                        {{ editingTag ? 'Enregistrer' : 'Ajouter' }}
                    </LoadingButton>
                </div>
            </form>
        </dialog>

        <button type="button" class="s-btn s-btn-ghost s-btn-sm tags-add" @click="openModal()">
            <font-awesome-icon :icon="['fas', 'plus']" /> Nouveau tag
        </button>

        <ConfirmDialog ref="confirmDialog" />
    </div>
</template>

<style scoped lang="scss">
.panel-alert {
    margin-bottom: 12px;
}

.tags-empty {
    margin: 0 0 12px;
    color: var(--s-faint);
    font-size: 14px;
}

.tag-rows {
    margin: 0;
    padding: 0;
    list-style: none;
    max-height: 50vh;
    overflow-y: auto;
}

.tag-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 0;
    border-top: 1px solid var(--s-border);

    .s-chip {
        font-size: 13px;
    }
}

.tag-actions {
    display: flex;
    gap: 6px;

    .s-icon-btn {
        width: 32px;
        height: 32px;
        font-size: 13px;
    }
}

.tags-add {
    margin-top: 16px;
}

.tag-field {
    margin: 16px 0 8px;
}
</style>
