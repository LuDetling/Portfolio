<script setup>
import { ref, computed, watch, nextTick, onBeforeUnmount } from 'vue';

// Visionneuse plein écran : v-model = index de l'image ouverte (null = fermée)
const props = defineProps({
    images: { type: Array, required: true }, // [{ src, alt }]
});
const index = defineModel({ type: Number, default: null });

const dialog = ref(null);
const current = computed(() => (index.value === null ? null : props.images[index.value]));
const multiple = computed(() => props.images.length > 1);

watch(index, async (value) => {
    document.documentElement.classList.toggle('lightbox-open', value !== null);
    await nextTick();
    if (value !== null && !dialog.value.open) dialog.value.showModal();
    if (value === null && dialog.value?.open) dialog.value.close();
});

const close = () => { index.value = null; };
onBeforeUnmount(() => document.documentElement.classList.remove('lightbox-open'));
const go = (step) => {
    if (!multiple.value) return;
    index.value = (index.value + step + props.images.length) % props.images.length;
};

const onKey = (e) => {
    if (e.key === 'ArrowRight') go(1);
    if (e.key === 'ArrowLeft') go(-1);
};

// Clic en dehors de l'image : on ferme
const onBackdrop = (e) => {
    if (e.target === e.currentTarget || e.target.classList.contains('lightbox-stage')) close();
};

// Glisser du doigt pour changer d'image sur mobile
let touchX = null;
const onTouchStart = (e) => { touchX = e.touches[0].clientX; };
const onTouchEnd = (e) => {
    if (touchX === null) return;
    const dx = e.changedTouches[0].clientX - touchX;
    if (Math.abs(dx) > 50) go(dx < 0 ? 1 : -1);
    touchX = null;
};
</script>

<template>
    <dialog ref="dialog" class="lightbox" aria-label="Image en grand" @close="close" @click="onBackdrop"
        @keydown="onKey" @touchstart.passive="onTouchStart" @touchend="onTouchEnd">
        <template v-if="current">
            <div class="lightbox-stage">
                <img :key="current.src" :src="current.src" :alt="current.alt" class="lightbox-img">
            </div>

            <p v-if="multiple" class="lightbox-count">{{ index + 1 }} / {{ images.length }}</p>

            <button type="button" class="lightbox-btn lightbox-close" aria-label="Fermer" @click="close">✕</button>
            <template v-if="multiple">
                <button type="button" class="lightbox-btn lightbox-prev" aria-label="Image précédente"
                    @click="go(-1)">‹</button>
                <button type="button" class="lightbox-btn lightbox-next" aria-label="Image suivante"
                    @click="go(1)">›</button>
            </template>
        </template>
    </dialog>
</template>

<style scoped lang="scss">
// Occupe exactement la zone visible (100vw inclurait la barre de défilement sous Windows)
.lightbox {
    position: fixed;
    inset: 0;
    width: auto;
    height: auto;
    max-width: none;
    max-height: none;
    margin: 0;
    padding: 0;
    border: 0;
    background: rgba(5, 8, 18, .94);
    color: var(--s-text);
    overflow: hidden;

    &::backdrop {
        background: rgba(5, 8, 18, .7);
        backdrop-filter: blur(4px);
    }
}

.lightbox-stage {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 64px 72px;
}

.lightbox-img {
    display: block;
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    border-radius: 10px;
    box-shadow: 0 30px 80px rgba(0, 0, 0, .6);
    animation: lightbox-in .2s ease-out;
}

@keyframes lightbox-in {
    from { opacity: 0; transform: scale(.98); }
}

.lightbox-count {
    position: absolute;
    top: 20px;
    left: 50%;
    transform: translateX(-50%);
    margin: 0;
    font: 500 13px var(--s-font-mono);
    color: var(--s-muted);
}

.lightbox-btn {
    position: absolute;
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    border: 1px solid var(--s-border-strong);
    background: rgba(18, 26, 46, .85);
    color: var(--s-text);
    font-size: 26px;
    line-height: 1;
    cursor: pointer;
    transition: border-color .2s, color .2s;

    &:hover,
    &:focus-visible {
        border-color: var(--s-green);
        color: var(--s-green);
    }
}

.lightbox-close {
    top: 12px;
    right: 12px;
    font-size: 18px;
}

.lightbox-prev,
.lightbox-next {
    top: 50%;
    transform: translateY(-50%);
}

.lightbox-prev { left: 12px; }
.lightbox-next { right: 12px; }

@media (max-width: 767px) {
    .lightbox-stage {
        padding: 56px 12px 80px;
    }

    // Flèches en bas de l'écran sur mobile, pour ne pas couvrir l'image
    .lightbox-prev,
    .lightbox-next {
        top: auto;
        bottom: 16px;
        transform: none;
    }

    .lightbox-prev { left: calc(50% - 60px); }
    .lightbox-next { right: calc(50% - 60px); }
}

@media (prefers-reduced-motion: reduce) {
    .lightbox-img { animation: none; }
}
</style>

<style>
/* Page figée derrière la visionneuse (scrollbar-gutter évite le décalage quand la barre disparaît) */
html.lightbox-open {
    overflow: hidden;
    scrollbar-gutter: stable;
}
</style>
