<script setup>
// Bouton qui affiche un rond qui tourne à la place de son contenu pendant une action
defineProps({
    loading: { type: Boolean, default: false },
    type: { type: String, default: 'button' },
});
</script>

<template>
    <button :type="type" :disabled="loading" :aria-busy="loading" class="btn loading-btn"
        :class="{ 'is-loading': loading }">
        <!-- Le contenu reste en place (invisible) pour que le bouton garde sa taille -->
        <span class="loading-btn-content">
            <slot />
        </span>
        <span v-if="loading" class="loading loading-spinner loading-md loading-btn-spinner" aria-hidden="true"></span>
    </button>
</template>

<style scoped lang="scss">
.loading-btn {
    position: relative;
}

.loading-btn-content {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.loading-btn.is-loading {
    // Pas de bouton "tout bleu" grisé : fond transparent, bordure et rond bien visibles
    background-color: transparent !important;
    border-color: currentColor !important;
    color: #91C4F2 !important;
    opacity: 1 !important;
    cursor: progress;

    .loading-btn-content {
        visibility: hidden;
    }
}

.loading-btn.is-loading.btn-error {
    color: var(--color-error) !important;
}

.loading-btn-spinner {
    position: absolute;
    inset: 0;
    margin: auto;
}
</style>
