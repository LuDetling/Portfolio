<script setup>
import router from '@/router';
import { ref } from 'vue';
import { useAuthStore } from '@/stores/auth';
import { useCookies } from "vue3-cookies";
import { VITE_API_URL } from '@/config';
import LoadingButton from '@/components/LoadingButton.vue';
const { cookies } = useCookies();

const username = ref('');
const password = ref('');
const loading = ref(false);
const error = ref(null);
const auth = useAuthStore();

const handleSubmit = async () => {
    loading.value = true;
    error.value = null;
    try {
        const response = await fetch(VITE_API_URL + '/login', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                username: username.value,
                password: password.value
            })
        });
        if (!response.ok) {
            error.value = response.status === 401 ? 'Identifiants incorrects.' : 'Connexion impossible, réessayez.';
            return;
        }
        const data = await response.json();
        cookies.set('token', data.token, 60 * 60);
        auth.login()
        router.push({ name: 'admin' });
    } catch (e) {
        console.log(e);
        error.value = 'Connexion impossible, réessayez.';
    } finally {
        loading.value = false;
    }
}
if (auth.user) {
    router.push({ name: 'home' });
}

</script>

<template>
    <main>
        <section>
            <form @submit.prevent="handleSubmit()" class="w-fit mx-auto">
                <fieldset class="fieldset bg-base-200 border-base-300 rounded-box w-xs border p-4">
                    <legend class="fieldset-legend">Login</legend>
                    <label for="username">Username :</label>
                    <input type="text" id="username" v-model="username" required class="input mb-4"/>
                    <label for="password">Mot de passe :</label>
                    <input type="password" id="password" v-model="password" required class="input mb-4"/>
                    <p v-if="error" role="alert" class="text-error">{{ error }}</p>
                    <LoadingButton type="submit" :loading="loading" class="btn-primary mt-4">
                        Se connecter
                    </LoadingButton>
                </fieldset>
            </form>
        </section>
    </main>
</template>

<style scoped lang="scss">
</style>
