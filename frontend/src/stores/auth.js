import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import router from '@/router'
import { VITE_API_URL } from '@/config'
import { apiFetch, setSessionExpiredHandler } from '@/utils/api'

// Simple indice (pas un secret) pour ne pas interroger l'API à chaque visite d'un visiteur anonyme
const HINT_KEY = 'has-session'

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null)
    const isAdmin = computed(() => !!user.value?.roles?.includes('ROLE_ADMIN'))
    let checking = null

    const clear = () => {
        user.value = null
        localStorage.removeItem(HINT_KEY)
    }

    // Charge l'utilisateur connecté (une seule fois), en renouvelant la session si besoin
    function ready() {
        if (user.value) return Promise.resolve(user.value)
        if (!localStorage.getItem(HINT_KEY)) return Promise.resolve(null)
        checking ??= apiFetch('/me')
            .then(async (response) => {
                if (!response.ok) { clear(); return null }
                user.value = await response.json()
                return user.value
            })
            .catch(() => null)
            .finally(() => { checking = null })
        return checking
    }

    async function login(username, password) {
        const response = await fetch(VITE_API_URL + '/login', {
            method: 'POST',
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username, password }),
        })
        if (!response.ok) return { ok: false, status: response.status }

        localStorage.setItem(HINT_KEY, '1')
        await ready()
        return { ok: !!user.value, status: response.status }
    }

    async function logout() {
        try {
            await fetch(VITE_API_URL + '/logout', { method: 'POST', credentials: 'include' })
        } catch (error) {
            console.error(error)
        }
        clear()
        router.push({ name: 'home' })
    }

    // Session expirée pendant l'utilisation de l'admin : retour à la connexion
    setSessionExpiredHandler(() => {
        clear()
        const current = router.currentRoute.value
        if (current.meta.requiresAuth) {
            router.push({ name: 'login', query: { redirect: current.fullPath } })
        }
    })

    ready()

    return { user, isAdmin, ready, login, logout }
})
