<script setup>
import { VITE_API_URL } from '@/config';
import { imageUrl } from '@/utils/images';
import { ref } from 'vue';
import LoadingButton from '@/components/LoadingButton.vue';
import { useCookies } from 'vue3-cookies';
const { cookies } = useCookies();

const projets = ref([]);
const page = ref(1);
const totalPages = ref(0);

const fetchProjets = async () => {
    try {
        const response = await fetch(VITE_API_URL + `/projects?page=${page.value}`);
        if (!response.ok) throw new Error('Pas de projet trouvé')
        let data = await response.json();
        projets.value = data.projects;
        totalPages.value = data.pages;
    } catch (error) {
        console.log(error);
    }
}

const changePage = (newPage) => {
    page.value = newPage;
    fetchProjets();
}

fetchProjets();

const deletingId = ref(null);

const deleteProject = async (id) => {
    deletingId.value = id;
    try {
        const response = await fetch(VITE_API_URL + '/project/' + id, {
            method: 'DELETE',
            headers: {
                "Authorization": 'Bearer ' + cookies.get('token'),
            }
        });
        if (!response.ok) {
            throw new Error('Erreur lors de la suppression du projet');
        }
        projets.value = projets.value.filter(projet => projet.id !== id);
    } catch (error) {
        console.error(error);
    } finally {
        deletingId.value = null;
    }
}


</script>

<template>
    <div class="flex gap-4 items-center place-content-between">
        <h1>Projets</h1>
        <router-link to="/admin/projets/create" class="btn btn-accent btn-sm"><font-awesome-icon
                :icon="['fas', 'plus']" /> Ajouter un projet</router-link>
    </div>
    <div class="overflow-x-auto">
        <table class="table table-zebra">
            <thead>
                <tr>
                    <th>Titre</th>
                    <!-- <th>Description</th> -->
                    <th>Tags</th>
                    <th class="options">Options</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="projet in projets" :key="projet.id">
                    <td class="img-title">
                        <router-link :to="'/projets/' + projet.id" class="flex items-center gap-2">
                            <img :src="imageUrl(projet.picture)" :alt="projet.title" class="mask h-12 w-12">
                            <span>{{ projet.title }}</span>
                        </router-link>
                    </td>
                    <!-- <td v-html="projet.shortDescription"></td> -->
                    <td>
                        <div class="flex gap-2 flex-wrap">
                            <span v-for="tag in projet.tags" :key="tag.id"
                                class="badge badge-soft badge-primary text-xs">{{ tag.name }}</span>
                        </div>
                    </td>
                    <td class="options">
                        <div class="flex gap-2">

                            <router-link :to="{ name: 'adminProjetsUpdate', params: { projetId: projet.id } }"
                                class="btn btn-soft btn-info"><font-awesome-icon
                                    :icon="['fas', 'pen-to-square']" /></router-link>
                            <LoadingButton @click="deleteProject(projet.id)" :loading="deletingId === projet.id"
                                class="btn-soft btn-error"><font-awesome-icon v-if="deletingId !== projet.id"
                                    :icon="['fas', 'trash']" /></LoadingButton>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        <ul class="pagination">
            <li v-if="page > 1">
                <button @click="changePage(page - 1)"><font-awesome-icon :icon="['fas', 'angle-left']" /></button>
            </li>
            <li v-for="i in totalPages" :key="i" v-if="totalPages > 1">
                <button @click="changePage(i)" :class="{ active: i === page }">{{ i }}</button>
            </li>
            <li v-if="page < totalPages">
                <button @click="changePage(page + 1)"><font-awesome-icon :icon="['fas', 'angle-right']" /></button>
            </li>
        </ul>
    </div>
</template>

<style scoped lang="scss">
</style>
