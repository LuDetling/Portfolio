import { VITE_API_URL } from '@/config'

// L'API pagine par 6 : on récupère la page 1, puis toutes les suivantes en parallèle.
// Le portfolio compte peu de projets, ça permet de filtrer côté navigateur.
export const fetchAllProjects = async () => {
    const getPage = async (page) => {
        const response = await fetch(`${VITE_API_URL}/projects?page=${page}`)
        if (!response.ok) throw new Error('Impossible de charger les projets')
        return response.json()
    }

    const first = await getPage(1)
    const others = await Promise.all(
        Array.from({ length: Math.max(0, (first.pages || 1) - 1) }, (_, i) => getPage(i + 2))
    )

    return [first, ...others].flatMap((page) => page.projects)
}

export const fetchRecentProjects = async () => {
    const response = await fetch(`${VITE_API_URL}/projects?page=1`)
    if (!response.ok) throw new Error('Impossible de charger les projets')
    const data = await response.json()
    return data.projects
}
