<script setup>
import { ref } from 'vue';

// Boîte de confirmation : const ok = await confirmRef.value.ask('Supprimer ?', 'Détail…')
const dialog = ref(null);
const title = ref('');
const message = ref('');
const confirmLabel = ref('Supprimer');
let resolver = null;

const ask = (askTitle, askMessage = '', label = 'Supprimer') => {
    title.value = askTitle;
    message.value = askMessage;
    confirmLabel.value = label;
    dialog.value.showModal();
    return new Promise((resolve) => { resolver = resolve; });
};

const answer = (value) => {
    dialog.value.close();
    resolver?.(value);
    resolver = null;
};

defineExpose({ ask });
</script>

<template>
    <!-- Échap ou clic à côté = annuler -->
    <dialog ref="dialog" class="s-dialog" @cancel.prevent="answer(false)" @click.self="answer(false)">
        <div class="s-dialog-box" role="alertdialog" aria-labelledby="confirm-title">
            <h2 id="confirm-title" class="s-dialog-title">{{ title }}</h2>
            <p v-if="message" class="s-dialog-text">{{ message }}</p>
            <div class="s-dialog-actions">
                <button type="button" class="s-btn s-btn-ghost" @click="answer(false)" autofocus>Annuler</button>
                <button type="button" class="s-btn s-btn-danger" @click="answer(true)">{{ confirmLabel }}</button>
            </div>
        </div>
    </dialog>
</template>
