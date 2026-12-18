<script setup>
import { VITE_API_URL } from '@/config';
import { imageUrl } from '@/utils/images';
import { Form, Field, ErrorMessage } from 'vee-validate';
import { useRoute } from 'vue-router';

import { ref } from 'vue';
import * as yup from 'yup';
import router from '@/router';

import Editor from 'primevue/editor';
import draggable from 'vuedraggable';

import { useCookies } from 'vue3-cookies';
const { cookies } = useCookies();
import LoadingButton from '@/components/LoadingButton.vue';
import { SHORT_DESCRIPTION_MAX, plainTextLength, toErrorList } from '@/utils/text';
import { computed } from 'vue';

const saving = ref(false);
const saveError = ref(null);

const route = useRoute();

const title = ref("");
const picture = ref("");
const newPicture = ref("");
const description = ref("");
const shortDescription = ref("");
const shortDescriptionLength = computed(() => plainTextLength(shortDescription.value));
const shortDescriptionTooLong = computed(() => shortDescriptionLength.value > SHORT_DESCRIPTION_MAX);
const link = ref("");
const tags = ref([]);
const tagsSelected = ref([]);
const images = ref([]);


const schema = yup.object({
    title: yup.string(),
    picture: yup.mixed(),
    description: yup.string(),
    shortDescription: yup.string(),
})

const getProjet = async () => {
    try {
        const response = await fetch(VITE_API_URL + '/project/' + route.params.projetId);
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        const data = await response.json();
        title.value = data.title;
        picture.value = data.picture;
        description.value = data.description;
        shortDescription.value = data.shortDescription;
        link.value = data.link;
        tagsSelected.value = data.tags.map(tag => tag.id)
        images.value = (data.images ?? []).map(image => ({ ...image, url: imageUrl(image.path) }));

        return data;
    } catch (error) {
        console.log(error);
    }
}

getProjet();

const getTags = async () => {
    try {
        const response = await fetch(VITE_API_URL + '/tags');
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        const data = await response.json();

        tags.value = data;
        return data;
    } catch (error) {
        console.log(error);
    }
}

getTags();

const updateProjet = async (el) => {
    const formData = new FormData();
    // formData.append('_method', 'PUT'); // Use PUT method for update
    formData.append('title', title.value);
    formData.append('picture', picture.value);
    formData.append('description', description.value);
    formData.append('shortDescription', shortDescription.value);
    formData.append('link', link.value || '');
    formData.append('tags', JSON.stringify(el.tags));
    // Images existantes à garder (dans l'ordre affiché) + nouvelles images, ajoutées à la fin
    formData.append('keptImages', JSON.stringify(images.value.filter(i => !i.file).map(i => i.id)));
    images.value.filter(i => i.file).forEach(i => formData.append('images[]', i.file));

    if (shortDescriptionTooLong.value) {
        saveError.value = [`Description courte : ${SHORT_DESCRIPTION_MAX} caractères maximum (actuellement ${shortDescriptionLength.value}).`];
        return;
    }

    saving.value = true;
    saveError.value = null;
    try {
        const response = await fetch(VITE_API_URL + '/project/' + route.params.projetId, {
            method: 'POST',
            body: formData,
            headers: {
                "Authorization": 'Bearer ' + cookies.get('token'),
            }
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            saveError.value = toErrorList(data.errors || data.message, 'Erreur lors de l\'enregistrement du projet.');
            return;
        }
        router.push({ name: 'admin' });
    } catch (error) {
        console.log(error)
        saveError.value = ['Erreur réseau, réessayez.'];
    } finally {
        saving.value = false;
    }
}

let newImageId = 0
const handleFiles = (e) => {
    Array.from(e.target.files).forEach(file => {
        images.value.push({ id: 'new-' + newImageId++, file, url: URL.createObjectURL(file) });
    });
    e.target.value = '';
}
const preview = ref(null)
let objectUrl = null
const changePicture = (e) => {
    const file = e.target.files[0]
    if (!file) return

    // Nettoyage de l’ancienne preview
    if (objectUrl) {
        URL.revokeObjectURL(objectUrl)
    }

    objectUrl = URL.createObjectURL(file)
    preview.value = objectUrl
}

const removeImage = (index, e) => {
    e.preventDefault();
    e.stopPropagation();
    // Libérer la mémoire des previews locales (les images existantes ont une vraie URL)
    if (images.value[index].file) {
        URL.revokeObjectURL(images.value[index].url);
    }
    images.value.splice(index, 1);
};
</script>

<template>
    <main>
        <router-link to="/admin" class="btn btn-ghost btn-sm mt-8 ml-4">
            <font-awesome-icon :icon="['fas', 'angle-left']" /> Retour à l'admin
        </router-link>
        <h1 class="text-center mt-8">Modifier le projet</h1>
        <Form @submit="updateProjet($event)" :validation-schema="schema" class="mx-auto w-fit">
            <fieldset class="fieldset bg-base-200 border-base-300 rounded-box border p-4">
                <legend class="fieldset-legend">Modifier un projet</legend>
                <div>
                    <label for="title">Titre:</label>
                    <Field type="text" name="title" v-model="title" required class="input" />
                    <ErrorMessage name="title" />
                </div>
                <div>
                    <label for="picture">Image principale:</label>
                    <Field id="picture" type="file" name="picture" v-model="picture" required rules="image"
                        class="file-input" @change="changePicture" />
                    <img v-if="preview" :src="preview" alt="">
                    <img v-else-if="typeof picture === 'string'" :src="imageUrl(picture)">
                    <ErrorMessage name="picture" />
                </div>
                <div>
                    <label for="images">Images (glisser pour réordonner) :</label>
                    <input id="images" type="file" accept="image/*" class="file-input" multiple
                        @change="handleFiles" />
                    <draggable v-model="images" item-key="id" class="preview-list flex gap-4 mt-4 flex-wrap"
                        ghost-class="ghost">
                        <template #item="{ element, index }">
                            <div class="image-card">
                                <img :src="element.url" />
                                <button @click="removeImage(index, $event)">×</button>
                            </div>
                        </template>
                    </draggable>
                </div>
                <div>
                    <label for="shortDescription">Description courte:</label>
                    <Editor name="shortDescription" editorStyle="height: 100px" required v-model="shortDescription" />
                    <p class="text-sm text-right mt-1" :class="shortDescriptionTooLong ? 'text-error font-bold' : 'opacity-70'">
                        {{ shortDescriptionLength }} / {{ SHORT_DESCRIPTION_MAX }}
                    </p>
                    <ErrorMessage name="shortDescription" />
                </div>
                <div>
                    <label for="description">Description:</label>
                    <Editor name="description" editorStyle="height: 200px" required v-model="description" />
                    <ErrorMessage name="description" />
                </div>
                <div>
                    <label for="link">Lien:</label>
                    <Field type="text" name="link" v-model="link" class="input" />
                    <ErrorMessage name="link" />
                </div>
                <div>
                    <label class="label" v-for="(tag, index) in tags" :key="index">
                        <Field name="tags" type="checkbox" class="checkbox" :value="tag.id" v-model="tagsSelected" />
                        {{ tag.name }}
                    </label>
                </div>

                <div v-if="saveError" role="alert" class="alert alert-error alert-soft">
                    <ul>
                        <li v-for="(err, i) in saveError" :key="i">{{ err }}</li>
                    </ul>
                </div>
                <LoadingButton type="submit" :loading="saving" class="btn-primary">
                    Modifier
                </LoadingButton>
            </fieldset>
        </Form>
    </main>
</template>

<style scoped lang="scss">
.p-editor {
    width: 500px;
}

fieldset>div {
    margin-bottom: 1rem;
}

label {
    display: block;
    margin-bottom: 0.3rem;
}

form {
    img {
        margin-top: 1rem;
        width: 100px;
        height: 100px;
        border-radius: 10px;
        object-fit: cover;
    }
}

.preview-list {

    .image-card {
        position: relative;

        img {
            margin-top: 0;
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
        }

        button {
            position: absolute;
            top: 0;
            right: 0;
            color: rgb(255, 0, 0);
            background: rgba($color: white, $alpha: .8);
            border: none;
            cursor: pointer;
            font-size: 2rem;
            width: 1rem;
            height: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    }
}
</style>
