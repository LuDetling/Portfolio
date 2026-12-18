<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import LoadingButton from '@/components/LoadingButton.vue';

const router = useRouter();
const route = useRoute();
const auth = useAuthStore();

const username = ref('');
const password = ref('');
const loading = ref(false);
const error = ref(null);

// Après connexion : retour à la page demandée (uniquement une page du site), sinon l'admin
const destination = () => {
    const redirect = route.query.redirect;
    return typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//')
        ? redirect
        : { name: 'admin' };
};

const handleSubmit = async () => {
    loading.value = true;
    error.value = null;
    try {
        const result = await auth.login(username.value, password.value);
        if (!result.ok) {
            error.value = result.status === 401 ? 'Identifiants incorrects.' : 'Connexion impossible, réessayez.';
            return;
        }
        router.push(destination());
    } catch (e) {
        console.error(e);
        error.value = 'Connexion impossible, réessayez.';
    } finally {
        loading.value = false;
    }
};

// Déjà connecté : pas besoin de repasser par le formulaire
auth.ready().then(() => {
    if (auth.user) router.replace(destination());
});
</script>

<template>
    <main class="site-page">
        <section class="s-container login-page">
            <form class="s-card login-card" @submit.prevent="handleSubmit()">
                <p class="s-eyebrow">~/login</p>
                <h1 class="login-title">Connexion</h1>
                <p class="login-text">Espace réservé à l’administration du portfolio.</p>

                <div class="s-field">
                    <label for="username">Email</label>
                    <input id="username" v-model="username" type="email" autocomplete="username" required
                        class="s-input" />
                </div>
                <div class="s-field">
                    <label for="password">Mot de passe</label>
                    <input id="password" v-model="password" type="password" autocomplete="current-password" required
                        class="s-input" />
                </div>

                <p v-if="error" role="alert" class="s-alert">{{ error }}</p>

                <LoadingButton type="submit" :loading="loading" class="s-btn s-btn-primary login-submit">
                    Se connecter
                </LoadingButton>
            </form>
        </section>
    </main>
</template>

<style scoped lang="scss">
.login-page {
    display: flex;
    justify-content: center;
    padding-top: 80px;
    padding-bottom: 100px;
}

.login-card {
    display: flex;
    flex-direction: column;
    gap: 18px;
    width: 100%;
    max-width: 420px;
    padding: 36px;

    .s-eyebrow {
        margin: 0;
    }
}

.login-title {
    margin: -8px 0 0;
    font-family: var(--s-font-title);
    font-size: 32px;
    font-weight: 700;
}

.login-text {
    margin: -8px 0 6px;
    font-size: 15px;
    color: var(--s-faint);
}

.login-submit {
    width: 100%;
    margin-top: 6px;
}

@media (max-width: 480px) {
    .login-card {
        padding: 24px;
    }
}
</style>
