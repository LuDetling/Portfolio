<script setup>
import { VITE_API_URL } from '@/config';
import { nextTick, ref } from 'vue';
import LoadingButton from '@/components/LoadingButton.vue';

import { useCookies } from 'vue3-cookies';
const { cookies } = useCookies();

const tags = ref([]);
const fetchTags = async () => {
    try {
        const response = await fetch(VITE_API_URL + '/tags');
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        tags.value = await response.json();
    } catch (error) {
        console.log(error)
    }
}

fetchTags();

// --- Suppression ---
const deletingId = ref(null);

const deleteTag = async (id) => {
    deletingId.value = id;
    try {
        const response = await fetch(VITE_API_URL + '/tags/' + id, {
            method: 'DELETE',
            headers: {
                'Authorization': 'Bearer ' + cookies.get('token')
            }
        });
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        tags.value = tags.value.filter(tag => tag.id !== id);
    } catch (error) {
        console.log(error)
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
                    'Authorization': 'Bearer ' + cookies.get('token')
                },
                body: JSON.stringify({ name: name.value.trim() })
            }
        );

        if (!response.ok) {
            saveError.value = 'Erreur lors de l\'enregistrement du tag.';
            return;
        }

        const saved = await response.json();
        if (isEdit) {
            tags.value = tags.value.map(tag => tag.id === saved.id ? saved : tag);
        } else {
            tags.value.push(saved);
        }
        closeModal();
    } catch (error) {
        console.log(error)
        saveError.value = 'Erreur réseau, réessayez.';
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="flex gap-4 items-center place-content-between mb-4">
        <h2>Tags</h2>
        <button @click="openModal()" class="btn btn-accent btn-sm">
            <font-awesome-icon :icon="['fas', 'plus']" /> Ajouter
        </button>
    </div>
    <ul class="list gap-2">
        <li v-for="tag in tags" :key="tag.id">
            <div class="flex gap-2 items-center place-content-between">
                <span class="tag-name">{{ tag.name }}</span>
                <div class="flex gap-2">
                    <button @click="openModal(tag)" class="btn btn-soft btn-info btn-xs" :aria-label="'Modifier ' + tag.name">
                        <font-awesome-icon :icon="['fas', 'pen-to-square']" />
                    </button>
                    <LoadingButton @click="deleteTag(tag.id)" :loading="deletingId === tag.id"
                        class="btn-soft btn-error btn-xs" :aria-label="'Supprimer ' + tag.name"><font-awesome-icon
                            v-if="deletingId !== tag.id" :icon="['fas', 'trash']" /></LoadingButton>
                </div>
            </div>
        </li>
    </ul>

    <dialog ref="modal" class="modal">
        <div class="modal-box">
            <h3 class="text-lg font-bold mb-4">{{ editingTag ? 'Modifier le tag' : 'Ajouter un tag' }}</h3>
            <form @submit.prevent="saveTag">
                <label for="tag-name" class="block mb-2">Nom :</label>
                <input id="tag-name" ref="nameInput" v-model="name" type="text" class="input w-full" maxlength="255" />
                <p v-if="saveError" role="alert" class="text-error mt-2">{{ saveError }}</p>
                <div class="modal-action">
                    <button type="button" class="btn btn-ghost" @click="closeModal">Annuler</button>
                    <LoadingButton type="submit" :loading="saving" class="btn-primary">
                        {{ editingTag ? 'Modifier' : 'Ajouter' }}
                    </LoadingButton>
                </div>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop">
            <button>Fermer</button>
        </form>
    </dialog>
</template>

<style scoped lang="scss"></style>
