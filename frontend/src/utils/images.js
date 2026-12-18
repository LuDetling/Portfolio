import { VITE_IMAGE_URL } from '@/config'

/**
 * Les images récentes sont des URLs Cloudinary complètes,
 * les anciennes sont un simple nom de fichier stocké sur l'API.
 */
export const imageUrl = (path) => {
    if (!path) return ''
    if (/^https?:\/\//.test(path)) return path
    return `${VITE_IMAGE_URL}/projects/${path}`
}
