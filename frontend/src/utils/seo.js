// Balises SEO de la page courante (titre, description, canonique, Open Graph, robots).
// Le site est une application Vue : Google exécute ce code et lit les balises mises à jour.

export const SITE_URL = 'https://lucas-detling.com'
export const SITE_NAME = 'Lucas Detling'
export const DEFAULT_TITLE = 'Lucas Detling — Développeur Fullstack'
export const DEFAULT_DESCRIPTION =
    'Portfolio de Lucas Detling, développeur fullstack (Symfony, Vue.js) : projets, compétences, parcours et contact.'
export const DEFAULT_IMAGE = `${SITE_URL}/og-image.png`

// Crée la balise si elle n'existe pas encore, puis fixe son contenu
const upsert = (selector, create, attribute, value) => {
    let el = document.head.querySelector(selector)
    if (value === null || value === undefined) {
        el?.remove()
        return
    }
    if (!el) {
        el = create()
        document.head.appendChild(el)
    }
    el.setAttribute(attribute, value)
}

const meta = (key, value, attr = 'name') =>
    upsert(`meta[${attr}="${key}"]`, () => {
        const el = document.createElement('meta')
        el.setAttribute(attr, key)
        return el
    }, 'content', value)

const link = (rel, href) =>
    upsert(`link[rel="${rel}"]`, () => {
        const el = document.createElement('link')
        el.setAttribute('rel', rel)
        return el
    }, 'href', href)

// Description propre : texte brut sur une ligne, coupé vers 160 caractères
const clean = (text) => {
    const plain = (text || '').replace(/\s+/g, ' ').trim()
    return plain.length > 160 ? plain.slice(0, 157).replace(/\s+\S*$/, '') + '…' : plain
}

export function setSeo({ title, description, path, image, noindex = false } = {}) {
    const fullTitle = title ? `${title} — ${SITE_NAME}` : DEFAULT_TITLE
    const desc = clean(description) || DEFAULT_DESCRIPTION
    const url = SITE_URL + (path ?? window.location.pathname)
    const img = image || DEFAULT_IMAGE

    document.title = fullTitle
    meta('description', desc)
    meta('robots', noindex ? 'noindex, follow' : null)
    link('canonical', noindex ? null : url)

    meta('og:title', fullTitle, 'property')
    meta('og:description', desc, 'property')
    meta('og:url', url, 'property')
    meta('og:image', img, 'property')
    meta('twitter:title', fullTitle)
    meta('twitter:description', desc)
    meta('twitter:image', img)
}
