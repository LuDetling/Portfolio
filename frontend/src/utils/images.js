import { VITE_IMAGE_URL } from '@/config'

/**
 * Les images récentes sont des URLs Cloudinary complètes,
 * les anciennes sont un simple nom de fichier stocké sur l'API.
 */
export const imageUrl = (path) => {
    if (!path) return ''
    // Cloudinary : format (WebP/AVIF) et qualité choisis automatiquement selon le navigateur
    if (/^https:\/\/res\.cloudinary\.com\/[^/]+\/image\/upload\/(?!f_auto)/.test(path)) {
        return path.replace('/image/upload/', '/image/upload/f_auto,q_auto/')
    }
    if (/^https?:\/\//.test(path)) return path
    return `${VITE_IMAGE_URL}/projects/${path}`
}
