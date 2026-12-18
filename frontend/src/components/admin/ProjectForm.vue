<script setup>
import { apiFetch } from '@/utils/api';
// Formulaire commun à la création et à la modification d'un projet.
// Sans projectId : création (POST /project/create). Avec : modification (POST /project/{id}).
import { ref, computed, watch, onBeforeUnmount } from 'vue';
import Editor from 'primevue/editor';
import draggable from 'vuedraggable';
import router from '@/router';
import { VITE_API_URL } from '@/config';
import { imageUrl } from '@/utils/images';
import { SHORT_DESCRIPTION_MAX, plainTextLength, toErrorList } from '@/utils/text';
import LoadingButton from '@/components/LoadingButton.vue';
import TagsList from '@/components/admin/TagsList.vue';

const props = defineProps({
    projectId: { type: [String, Number], default: null },
});

const isEdit = computed(() => props.projectId !== null && props.projectId !== undefined);

const loading = ref(isEdit.value);
const notFound = ref(false);
const saving = ref(false);
const saveError = ref(null);

const title = ref('');
// Adresse de la page projet : vide = calculée par l'API depuis le titre
const slug = ref('');
const slugify = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase()
    .replace(/&/g, ' et ').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 120);
const slugPreview = computed(() => slugify(title.value) || 'nom-du-projet');
const link = ref('');
const shortDescription = ref('');
const description = ref('');
const allTags = ref([]);
const tagsSelected = ref([]);

// Image principale : l'URL existante (modification) et/ou le nouveau fichier choisi
const currentPicture = ref('');
const pictureFile = ref(null);
const picturePreview = ref(null);

// Captures : { id, url, path? } pour les existantes, { id: 'new-n', file, url } pour les nouvelles
const images = ref([]);
let newImageId = 0;

const shortDescriptionLength = computed(() => plainTextLength(shortDescription.value));
const shortDescriptionTooLong = computed(() => shortDescriptionLength.value > SHORT_DESCRIPTION_MAX);
const pictureSrc = computed(() => picturePreview.value || (currentPicture.value ? imageUrl(currentPicture.value) : null));

const loadTags = async () => {
    try {
        const response = await fetch(VITE_API_URL + '/tags');
        if (!response.ok) throw new Error('tags');
        allTags.value = await response.json();
    } catch (error) {
        console.error(error);
    }
};

const loadProject = async () => {
    try {
        const response = await fetch(VITE_API_URL + '/project/' + props.projectId);
        if (!response.ok) throw new Error('Projet introuvable');
        const data = await response.json();
        title.value = data.title;
        slug.value = data.slug ?? '';
        link.value = data.link && data.link !== 'null' ? data.link : '';
        shortDescription.value = data.shortDescription ?? '';
        description.value = data.description ?? '';
        currentPicture.value = data.picture;
        tagsSelected.value = (data.tags ?? []).map((tag) => tag.id);
        images.value = (data.images ?? []).map((image) => ({ ...image, url: imageUrl(image.path) }));
    } catch (error) {
        console.error(error);
        notFound.value = true;
    } finally {
        loading.value = false;
    }
};

loadTags();
if (isEdit.value) loadProject();

// --- Tags : création rapide depuis le formulaire, gestion (renommer / supprimer) dans une modale ---
const newTagName = ref('');
const addingTag = ref(false);
const tagError = ref(null);
const tagsDialog = ref(null);

const addTag = async () => {
    const name = newTagName.value.trim();
    tagError.value = null;
    if (!name || addingTag.value) return;

    // Tag déjà existant (sans tenir compte des majuscules) : on le coche simplement
    const existing = allTags.value.find((t) => t.name.toLowerCase() === name.toLowerCase());
    if (existing) {
        if (!tagsSelected.value.includes(existing.id)) tagsSelected.value = [...tagsSelected.value, existing.id];
        newTagName.value = '';
        return;
    }

    addingTag.value = true;
    try {
        const response = await apiFetch('/tags/create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name }),
        });
        if (!response.ok) throw new Error('Création refusée (' + response.status + ')');
        const saved = await response.json();
        allTags.value = [...allTags.value, saved];
        tagsSelected.value = [...tagsSelected.value, saved.id];
        newTagName.value = '';
    } catch (error) {
        console.error(error);
        tagError.value = 'Le tag n’a pas pu être créé.';
    } finally {
        addingTag.value = false;
    }
};

// Un tag supprimé depuis la modale ne doit plus être coché
watch(allTags, (list) => {
    const ids = new Set(list.map((t) => t.id));
    tagsSelected.value = tagsSelected.value.filter((id) => ids.has(id));
});

const toggleTag = (id) => {
    tagsSelected.value = tagsSelected.value.includes(id)
        ? tagsSelected.value.filter((t) => t !== id)
        : [...tagsSelected.value, id];
};

const pictureInput = ref(null);
const onPictureChange = (event) => {
    const file = event.target.files[0];
    if (!file) return;
    if (picturePreview.value) URL.revokeObjectURL(picturePreview.value);
    pictureFile.value = file;
    picturePreview.value = URL.createObjectURL(file);
};

const imagesInput = ref(null);
const onImagesChange = (event) => {
    Array.from(event.target.files).forEach((file) => {
        images.value.push({ id: 'new-' + newImageId++, file, url: URL.createObjectURL(file) });
    });
    event.target.value = '';
};

const removeImage = (index) => {
    if (images.value[index].file) URL.revokeObjectURL(images.value[index].url);
    images.value.splice(index, 1);
};

onBeforeUnmount(() => {
    if (picturePreview.value) URL.revokeObjectURL(picturePreview.value);
    images.value.filter((i) => i.file).forEach((i) => URL.revokeObjectURL(i.url));
});

const validate = () => {
    const errors = [];
    if (!title.value.trim()) errors.push('Titre : obligatoire.');
    if (!isEdit.value && !pictureFile.value) errors.push('Image principale : choisissez une image.');
    if (!plainTextLength(shortDescription.value)) errors.push('Description courte : obligatoire.');
    if (shortDescriptionTooLong.value) {
        errors.push(`Description courte : ${SHORT_DESCRIPTION_MAX} caractères maximum (actuellement ${shortDescriptionLength.value}).`);
    }
    if (!plainTextLength(description.value)) errors.push('Description : obligatoire.');
    return errors;
};

const submit = async () => {
    const errors = validate();
    if (errors.length) {
        saveError.value = errors;
        return;
    }

    const formData = new FormData();
    formData.append('title', title.value.trim());
    // Champ vidé en modification : nouvelle adresse calculée depuis le titre
    formData.append('slug', slugify(slug.value) || (isEdit.value ? slugify(title.value) : ''));
    formData.append('link', link.value.trim());
    formData.append('shortDescription', shortDescription.value);
    formData.append('description', description.value);
    formData.append('tags', JSON.stringify(tagsSelected.value));
    if (pictureFile.value) formData.append('picture', pictureFile.value);
    if (isEdit.value) {
        // Images existantes à garder, dans l'ordre affiché ; les nouvelles sont ajoutées à la fin
        formData.append('keptImages', JSON.stringify(images.value.filter((i) => !i.file).map((i) => i.id)));
    }
    images.value.filter((i) => i.file).forEach((i) => formData.append('images[]', i.file));

    saving.value = true;
    saveError.value = null;
    try {
        const url = isEdit.value ? '/project/' + props.projectId : '/project/create';
        const response = await apiFetch(url, {
            method: 'POST',
            body: formData,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            saveError.value = toErrorList(data.errors || data.message, 'Erreur lors de l’enregistrement du projet.');
            return;
        }
        router.push({ name: 'admin' });
    } catch (error) {
        console.error(error);
        saveError.value = ['Erreur réseau, réessayez.'];
    } finally {
        saving.value = false;
    }
};
</script>

<template>
    <main class="site-page">
        <div class="s-container form-page">
            <router-link to="/admin" class="back-link">
                <font-awesome-icon :icon="['fas', 'angle-left']" /> Retour à l’admin
            </router-link>

            <header class="form-head">
                <p class="s-eyebrow">~/admin/projets</p>
                <h1 class="s-h2">{{ isEdit ? 'Modifier le projet' : 'Ajouter un projet' }}</h1>
            </header>

            <div v-if="loading" class="form-state">
                <span class="loading loading-spinner loading-lg" aria-label="Chargement du projet"></span>
            </div>

            <div v-else-if="notFound" class="form-state">
                <p>Ce projet n’existe pas ou plus.</p>
                <router-link to="/admin" class="s-btn s-btn-ghost">Retour à l’admin</router-link>
            </div>

            <form v-else class="project-form" novalidate @submit.prevent="submit">
                <div class="form-grid">
                    <!-- Contenu -->
                    <section class="s-card form-section main-col" aria-labelledby="sec-content">
                        <h2 id="sec-content" class="section-title">Contenu</h2>

                        <div class="two-cols">
                            <div class="s-field">
                                <label for="title">Titre</label>
                                <input id="title" v-model="title" type="text" class="s-input" required
                                    placeholder="ex. FestiGloops">
                            </div>
                            <div class="s-field">
                                <label for="link">Lien du site <small>(facultatif)</small></label>
                                <input id="link" v-model="link" type="url" class="s-input"
                                    placeholder="https://…">
                            </div>
                        </div>

                        <div class="s-field">
                            <label for="slug">Adresse de la page <small>(facultatif)</small></label>
                            <div class="slug-input">
                                <span class="slug-prefix" aria-hidden="true">lucas-detling.com/projets/</span>
                                <input id="slug" v-model="slug" type="text" class="s-input" :placeholder="slugPreview"
                                    autocomplete="off" spellcheck="false" aria-describedby="slug-hint">
                            </div>
                            <p id="slug-hint" class="field-hint">
                                Vide : calculée depuis le titre. Changer l’adresse d’un projet déjà partagé rend
                                ses anciens liens introuvables.
                            </p>
                        </div>

                        <div class="s-field">
                            <div class="field-head">
                                <span id="short-label">Description courte</span>
                                <span class="counter" :class="{ over: shortDescriptionTooLong }" aria-live="polite">
                                    {{ shortDescriptionLength }} / {{ SHORT_DESCRIPTION_MAX }}
                                </span>
                            </div>
                            <p class="field-hint">Affichée sur les cartes et en haut de la page du projet.</p>
                            <Editor v-model="shortDescription" editorStyle="height: 110px" class="s-editor"
                                aria-labelledby="short-label" />
                        </div>

                        <div class="s-field">
                            <span id="desc-label">Description</span>
                            <p class="field-hint">Le contenu de la section « Le projet ».</p>
                            <Editor v-model="description" editorStyle="height: 280px" class="s-editor"
                                aria-labelledby="desc-label" />
                        </div>
                    </section>

                    <!-- Colonne latérale -->
                    <div class="side-col">
                        <section class="s-card form-section" aria-labelledby="sec-picture">
                            <h2 id="sec-picture" class="section-title">Image principale</h2>
                            <button type="button" class="picture-drop" @click="pictureInput.click()"
                                :aria-label="pictureSrc ? 'Changer l’image principale' : 'Choisir l’image principale'">
                                <img v-if="pictureSrc" :src="pictureSrc" alt="">
                                <span v-else class="picture-empty">
                                    <font-awesome-icon :icon="['fas', 'plus']" />
                                    Choisir une image
                                </span>
                            </button>
                            <input ref="pictureInput" type="file" accept="image/*" class="sr-only" tabindex="-1"
                                @change="onPictureChange">
                            <p class="field-hint">
                                {{ pictureSrc ? 'Cliquez sur l’image pour la remplacer.' : 'Format paysage conseillé (16/10).' }}
                                10 Mo maximum.
                            </p>
                        </section>

                        <section class="s-card form-section" aria-labelledby="sec-tags">
                            <h2 id="sec-tags" class="section-title">Technologies</h2>
                            <div class="tag-picker" role="group" aria-labelledby="sec-tags">
                                <button v-for="tag in allTags" :key="tag.id" type="button" class="tag-toggle"
                                    :class="{ active: tagsSelected.includes(tag.id) }"
                                    :aria-pressed="tagsSelected.includes(tag.id)" @click="toggleTag(tag.id)">
                                    <font-awesome-icon v-if="tagsSelected.includes(tag.id)" :icon="['fas', 'check']" />
                                    {{ tag.name }}
                                </button>
                            </div>
                            <p v-if="!allTags.length" class="field-hint">Aucun tag pour l’instant : créez-en un ci-dessous.</p>

                            <!-- Entrée dans ce champ : crée le tag sans envoyer le formulaire du projet -->
                            <div class="tag-create">
                                <label for="new-tag" class="sr-only">Nouveau tag</label>
                                <input id="new-tag" v-model="newTagName" type="text" class="s-input" maxlength="255"
                                    placeholder="Nouveau tag (ex. Docker)" @keydown.enter.prevent="addTag">
                                <LoadingButton type="button" class="s-btn s-btn-ghost s-btn-sm" :loading="addingTag"
                                    :disabled="!newTagName.trim()" @click="addTag">
                                    <font-awesome-icon :icon="['fas', 'plus']" /> Créer
                                </LoadingButton>
                            </div>
                            <p v-if="tagError" role="alert" class="s-error">{{ tagError }}</p>

                            <button type="button" class="manage-tags" @click="tagsDialog.showModal()">
                                <font-awesome-icon :icon="['fas', 'pen-to-square']" /> Gérer les tags
                            </button>
                        </section>
                    </div>

                    <!-- Captures -->
                    <section class="s-card form-section full-col" aria-labelledby="sec-images">
                        <div class="section-head">
                            <div>
                                <h2 id="sec-images" class="section-title">Captures du carrousel</h2>
                                <p class="field-hint">Glissez les images pour changer leur ordre.</p>
                            </div>
                            <button type="button" class="s-btn s-btn-ghost s-btn-sm" @click="imagesInput.click()">
                                <font-awesome-icon :icon="['fas', 'plus']" /> Ajouter des images
                            </button>
                            <input ref="imagesInput" type="file" accept="image/*" multiple class="sr-only"
                                tabindex="-1" @change="onImagesChange">
                        </div>

                        <draggable v-model="images" item-key="id" class="gallery" ghost-class="ghost"
                            :animation="150">
                            <template #item="{ element, index }">
                                <figure class="gallery-item">
                                    <img :src="element.url" :alt="'Capture ' + (index + 1)">
                                    <span class="gallery-index">{{ index + 1 }}</span>
                                    <span v-if="element.file" class="gallery-new">nouvelle</span>
                                    <button type="button" class="gallery-remove" :aria-label="'Retirer la capture ' + (index + 1)"
                                        title="Retirer" @click="removeImage(index)">
                                        <font-awesome-icon :icon="['fas', 'xmark']" />
                                    </button>
                                </figure>
                            </template>
                        </draggable>
                        <p v-if="!images.length" class="gallery-empty">Aucune capture pour l’instant.</p>
                    </section>
                </div>

                <div class="form-actions">
                    <div v-if="saveError" role="alert" class="s-alert">
                        <ul>
                            <li v-for="(err, i) in saveError" :key="i">{{ err }}</li>
                        </ul>
                    </div>
                    <div class="form-buttons">
                        <router-link to="/admin" class="s-btn s-btn-ghost">Annuler</router-link>
                        <LoadingButton type="submit" :loading="saving" class="s-btn s-btn-primary">
                            {{ isEdit ? 'Enregistrer les modifications' : 'Créer le projet' }}
                        </LoadingButton>
                    </div>
                </div>
            </form>

            <!-- Modale : renommer / supprimer / ajouter des tags (partagés par tous les projets) -->
            <dialog ref="tagsDialog" class="s-dialog tags-dialog" @click.self="tagsDialog.close()">
                <div class="s-dialog-box">
                    <div class="tags-dialog-head">
                        <h2 class="s-dialog-title">Gérer les tags</h2>
                        <button type="button" class="s-icon-btn" aria-label="Fermer" @click="tagsDialog.close()">
                            <font-awesome-icon :icon="['fas', 'xmark']" />
                        </button>
                    </div>
                    <p class="s-dialog-text">Les tags sont communs à tous les projets : un changement ici s’applique partout.</p>
                    <TagsList v-model:tags="allTags" class="tags-dialog-list" />
                </div>
            </dialog>
        </div>
    </main>
</template>

<style scoped lang="scss">
.form-page {
    padding-top: 32px;
    padding-bottom: 80px;
}

.back-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    color: var(--s-faint);
    text-decoration: none;

    &:hover {
        color: var(--s-green);
    }
}

.form-head {
    margin: 20px 0 28px;
}

.form-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
    padding: 80px 0;
    color: var(--s-faint);
}

.form-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 340px;
    gap: 24px;
    align-items: start;
}

.full-col {
    grid-column: 1 / -1;
}

.side-col {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.form-section {
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding: 24px;
    min-width: 0;
}

.section-title {
    margin: 0;
    font-family: var(--s-font-title);
    font-size: 19px;
    font-weight: 700;
}

.section-head {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;

    .field-hint {
        margin-top: 4px;
    }
}

.two-cols {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.slug-input {
    display: flex;
    align-items: stretch;

    .slug-prefix {
        display: flex;
        align-items: center;
        padding: 0 12px;
        border: 1px solid var(--s-border-strong);
        border-right: 0;
        border-radius: 8px 0 0 8px;
        background: var(--s-surface);
        color: var(--s-faint);
        font: 500 13px var(--s-font-mono);
        white-space: nowrap;
    }

    .s-input {
        flex: 1;
        min-width: 0;
        border-radius: 0 8px 8px 0;
        font-family: var(--s-font-mono);
    }

    @media (max-width: 600px) {
        .slug-prefix {
            display: none;
        }

        .s-input {
            border-radius: 8px;
        }
    }
}

.s-field small {
    color: var(--s-faint);
}

.field-head {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
}

.field-hint {
    margin: 0;
    font-size: 13px;
    color: var(--s-faint);
}

.counter {
    font-family: var(--s-font-mono);
    font-size: 12px;
    color: var(--s-faint);

    &.over {
        color: #ff8a8a;
        font-weight: 700;
    }
}

/* Éditeur PrimeVue (Quill) aux couleurs du site */
.s-editor {
    margin-top: 4px;

    :deep(.p-editor-toolbar),
    :deep(.ql-toolbar) {
        background: var(--s-bg);
        border: 1px solid var(--s-border-strong) !important;
        border-bottom: 0 !important;
        border-radius: 10px 10px 0 0;
    }

    :deep(.p-editor-content),
    :deep(.ql-container) {
        background: var(--s-bg);
        border: 1px solid var(--s-border-strong) !important;
        border-radius: 0 0 10px 10px;
        color: var(--s-text);
        font-family: var(--s-font);
        font-size: 15px;
    }

    // Le thème Aura impose son propre fond : on le remplace par celui du site
    --p-editor-content-background: var(--s-bg);
    --p-editor-content-color: var(--s-text);
    --p-editor-toolbar-background: var(--s-bg);

    :deep(.ql-editor) {
        background: var(--s-bg) !important;
        color: var(--s-text) !important;
        line-height: 1.6;
    }

    :deep(.ql-editor.ql-blank::before) {
        color: var(--s-faint);
    }

    :deep(.ql-stroke) {
        stroke: var(--s-muted);
    }

    :deep(.ql-fill) {
        fill: var(--s-muted);
    }

    :deep(.ql-picker) {
        color: var(--s-muted);
    }

    :deep(.ql-picker-options) {
        background: var(--s-surface);
        border-color: var(--s-border-strong);
    }

    :deep(button:hover .ql-stroke),
    :deep(.ql-active .ql-stroke) {
        stroke: var(--s-green);
    }

    :deep(button:hover .ql-fill),
    :deep(.ql-active .ql-fill) {
        fill: var(--s-green);
    }
}

.s-editor:focus-within {
    :deep(.p-editor-toolbar),
    :deep(.ql-toolbar),
    :deep(.p-editor-content),
    :deep(.ql-container) {
        border-color: var(--s-green) !important;
    }
}

/* Image principale */
.picture-drop {
    display: block;
    width: 100%;
    aspect-ratio: 16 / 10;
    padding: 0;
    border-radius: 12px;
    border: 1px dashed var(--s-border-strong);
    background: var(--s-bg);
    overflow: hidden;
    cursor: pointer;
    transition: border-color .2s;

    &:hover,
    &:focus-visible {
        border-color: var(--s-green);
    }

    img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: top;
    }
}

.picture-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 100%;
    color: var(--s-faint);
    font-size: 14px;
}

/* Choix des tags */
.tag-picker {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.tag-toggle {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 34px;
    padding: 0 12px;
    border-radius: 999px;
    border: 1px solid var(--s-border-strong);
    background: transparent;
    color: var(--s-text-soft);
    font-family: var(--s-font-mono);
    font-size: 12px;
    cursor: pointer;
    transition: border-color .2s, color .2s, background-color .2s;

    &:hover {
        border-color: var(--s-blue);
        color: var(--s-blue);
    }

    &.active {
        background: rgba(113, 247, 159, 0.12);
        border-color: var(--s-green);
        color: var(--s-green);
    }
}

.tag-create {
    display: flex;
    gap: 8px;

    .s-input {
        min-height: 38px;
        padding: 6px 12px;
        font-size: 14px;
    }

    .s-btn {
        flex-shrink: 0;
    }

    .s-btn:disabled {
        opacity: .45;
        cursor: not-allowed;
        transform: none;
    }
}

.manage-tags {
    align-self: flex-start;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0;
    border: 0;
    background: none;
    color: var(--s-blue);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;

    &:hover {
        color: var(--s-green);
    }
}

.tags-dialog {
    width: min(520px, calc(100vw - 32px));
}

.tags-dialog-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}

.tags-dialog-list {
    margin-top: 16px;
}

/* Captures */
.gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(130px, 40%), 1fr));
    gap: 14px;
}

.gallery-item {
    position: relative;
    margin: 0;
    aspect-ratio: 4 / 3;
    border-radius: 10px;
    border: 1px solid var(--s-border);
    background: var(--s-bg);
    overflow: hidden;
    cursor: grab;

    img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: top;
        pointer-events: none;
    }

    &.ghost {
        opacity: .4;
        border-color: var(--s-green);
    }
}

.gallery-index,
.gallery-new {
    position: absolute;
    top: 8px;
    padding: 2px 8px;
    border-radius: 999px;
    background: rgba(11, 16, 32, 0.85);
    font-family: var(--s-font-mono);
    font-size: 11px;
}

.gallery-index {
    left: 8px;
    color: var(--s-text);
}

.gallery-new {
    left: 40px;
    color: var(--s-green);
}

.gallery-remove {
    position: absolute;
    top: 6px;
    right: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    border: 0;
    background: rgba(11, 16, 32, 0.85);
    color: var(--s-text);
    cursor: pointer;
    transition: background-color .2s, color .2s;

    &:hover,
    &:focus-visible {
        background: #ff8a8a;
        color: var(--s-bg);
    }
}

.gallery-empty {
    margin: 0;
    padding: 28px;
    border: 1px dashed var(--s-border-strong);
    border-radius: 10px;
    text-align: center;
    font-size: 14px;
    color: var(--s-faint);
}

/* Actions */
.form-actions {
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-top: 24px;
}

.form-buttons {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 12px;
}

.sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    border: 0;
}

@media (max-width: 1023px) {
    .form-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 767px) {
    .two-cols {
        grid-template-columns: 1fr;
    }

    .form-section {
        padding: 18px;
    }

    .form-buttons .s-btn {
        flex: 1;
    }
}
</style>
