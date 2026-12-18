<template>
    <main class="site-page">
        <section class="s-container not-found">
            <p class="s-eyebrow">~/404</p>
            <h1 class="s-h1">Page introuvable</h1>
            <p class="not-found-text">Cette page n’existe pas ou a été déplacée.</p>
            <div class="not-found-actions">
                <router-link to="/" class="s-btn s-btn-primary">Retour à l’accueil</router-link>
                <router-link to="/projets" class="s-btn s-btn-ghost">Voir les projets</router-link>
            </div>
        </section>
    </main>
</template>

<style scoped lang="scss">
.not-found {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 16px;
    padding-top: 120px;
    padding-bottom: 120px;
    text-align: center;
}

.not-found-text {
    margin: 0;
    color: var(--s-muted);
}

.not-found-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 12px;
    margin-top: 12px;
}
</style>
