<template>
    <section id="contact" class="s-container s-section">
        <p class="s-eyebrow">03 — Contact</p>
        <div class="s-card contact-card">
            <div class="contact-intro">
                <h2 class="s-h2">Travaillons ensemble</h2>
                <p class="s-lead">
                    Vous cherchez un développeur impliqué, prêt à s’investir dans une équipe et à relever des défis
                    techniques&nbsp;? Je serais ravi d’échanger avec vous.
                </p>
                <ul class="contact-direct">
                    <li>
                        <span>Email</span>
                        <a href="mailto:lucas.detling@gmail.com">lucas.detling@gmail.com</a>
                    </li>
                    <li>
                        <span>Téléphone</span>
                        <a href="tel:+33668372876">+33 6 68 37 28 76</a>
                    </li>
                </ul>
            </div>

            <Form @submit="submitForm" :validation-schema="schema" class="contact-form">
                <div class="s-field">
                    <label for="firstname">Prénom</label>
                    <Field id="firstname" type="text" name="firstname" autocomplete="given-name" class="s-input" />
                    <ErrorMessage name="firstname" class="s-error" />
                </div>
                <div class="s-field">
                    <label for="lastname">Nom</label>
                    <Field id="lastname" type="text" name="lastname" autocomplete="family-name" class="s-input" />
                    <ErrorMessage name="lastname" class="s-error" />
                </div>
                <div class="s-field">
                    <label for="email">Email</label>
                    <Field id="email" type="email" name="email" autocomplete="email" class="s-input" />
                    <ErrorMessage name="email" class="s-error" />
                </div>
                <div class="s-field">
                    <label for="phone">Téléphone <small>(facultatif)</small></label>
                    <Field id="phone" type="tel" name="phone" autocomplete="tel" class="s-input" />
                    <ErrorMessage name="phone" class="s-error" />
                </div>
                <div class="s-field full">
                    <label for="message">Message</label>
                    <Field id="message" as="textarea" name="message" rows="5" class="s-input" />
                    <ErrorMessage name="message" class="s-error" />
                </div>

                <!-- Honeypot anti-spam : invisible pour les humains, rempli par les bots -->
                <div class="hp-field" aria-hidden="true">
                    <label for="website">Ne pas remplir</label>
                    <Field type="text" id="website" name="website" tabindex="-1" autocomplete="off" />
                </div>

                <div class="full contact-submit">
                    <LoadingButton type="submit" :loading="sending" class="s-btn s-btn-primary">
                        Envoyer le message
                    </LoadingButton>
                    <p v-if="success" role="status" class="contact-feedback ok">{{ success }}</p>
                    <p v-if="errorContact" role="alert" class="contact-feedback ko">{{ errorContact }}</p>
                </div>
            </Form>
        </div>
    </section>
</template>

<script setup>
import { Form, Field, ErrorMessage } from 'vee-validate';
import * as yup from 'yup';
import { ref } from "vue";
import { VITE_API_URL } from '@/config';
import LoadingButton from '@/components/LoadingButton.vue';

const sending = ref(false);
const errorContact = ref(null);
const success = ref(null);
const required = "Ce champ est requis";

const schema = yup.object({
    email: yup.string().required(required).email("Ceci n'est pas une adresse email valide"),
    phone: yup.string()
        .transform((value) => value || undefined)
        .matches(/^\+?[0-9\s]+$/, "Le numéro ne doit contenir que des chiffres et des espaces")
        .min(10, "Le numéro doit faire au moins 10 caractères"),
    firstname: yup.string().required(required),
    lastname: yup.string().required(required),
    message: yup.string().required(required).min(5, "Votre message doit faire au moins 5 caractères"),
})

const submitForm = async (values, { resetForm }) => {
    sending.value = true;
    success.value = null;
    errorContact.value = null;
    try {
        const response = await fetch(VITE_API_URL + '/contact', {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
            },
            body: JSON.stringify(values)
        })

        if (response.ok) {
            resetForm();
            success.value = "Merci, votre message a bien été envoyé. Je vous réponds rapidement !";
        } else {
            errorContact.value = "Une erreur est survenue lors de l'envoi du message. Vous pouvez aussi m'écrire directement par email.";
        }
    } catch (error) {
        console.error(error)
        errorContact.value = "Une erreur est survenue lors de l'envoi du message. Vous pouvez aussi m'écrire directement par email.";
    } finally {
        sending.value = false;
    }
}
</script>

<style lang="scss" scoped>
.contact-card {
    display: flex;
    flex-wrap: wrap;
    gap: 48px;
    padding: 48px;
}

.contact-intro {
    flex: 1 1 340px;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.contact-direct {
    display: flex;
    flex-direction: column;
    gap: 14px;
    margin: 8px 0 0;
    padding: 0;
    list-style: none;

    span {
        display: block;
        font-size: 13px;
        color: var(--s-faint);
    }

    a {
        font-family: var(--s-font-mono);
        font-size: 15px;
        color: var(--s-green);
        text-decoration: none;
        word-break: break-all;

        &:hover {
            text-decoration: underline;
        }
    }
}

.contact-form {
    flex: 1 1 420px;
    min-width: 0;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px 16px;

    .full {
        grid-column: 1 / -1;
    }

    small {
        color: var(--s-faint);
    }

    textarea.s-input {
        resize: vertical;
        min-height: 130px;
    }
}

.contact-submit {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
    margin-top: 4px;
}

.contact-feedback {
    margin: 0;
    font-size: 15px;

    &.ok {
        color: var(--s-green);
    }

    &.ko {
        color: #ff8a8a;
    }
}

.hp-field {
    position: absolute;
    left: -10000px;
    width: 1px;
    height: 1px;
    overflow: hidden;
}

@media (max-width: 767px) {
    .contact-card {
        padding: 28px 20px;
        gap: 32px;
    }

    .contact-form {
        grid-template-columns: 1fr;
    }
}
</style>
