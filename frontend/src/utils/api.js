import { VITE_API_URL } from '@/config'

/*
 * Appels à l'API authentifiés par cookies httpOnly (JWT + refresh token) :
 * le JavaScript ne voit jamais les jetons, le navigateur les envoie tout seul.
 * Quand le JWT (15 min) a expiré, on le renouvelle avec le refresh token puis on rejoue la requête.
 */

let refreshing = null
let onSessionExpired = () => {}

// Appelé quand la session ne peut plus être renouvelée (refresh token expiré ou révoqué)
export const setSessionExpiredHandler = (handler) => { onSessionExpired = handler }

// Un seul renouvellement à la fois : le refresh token ne sert qu'une fois (rotation)
export const refreshSession = () => {
    refreshing ??= fetch(VITE_API_URL + '/token/refresh', { method: 'POST', credentials: 'include' })
        .then((response) => response.ok)
        .catch(() => false)
        .finally(() => { refreshing = null })
    return refreshing
}

export async function apiFetch(path, options = {}) {
    const send = () => fetch(VITE_API_URL + path, { ...options, credentials: 'include' })

    let response = await send()
    if (response.status === 401 && await refreshSession()) {
        response = await send()
    }
    if (response.status === 401) onSessionExpired()
    return response
}
