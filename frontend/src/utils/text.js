// Limite de la description courte, comptée comme côté API (texte visible, sans le HTML)
export const SHORT_DESCRIPTION_MAX = 255

export const plainTextLength = (html) => {
    if (!html) return 0
    const doc = new DOMParser().parseFromString(html, 'text/html')
    return [...(doc.body.textContent ?? '').trim()].length // compte les emojis comme 1, comme mb_strlen
}

// L'API renvoie les erreurs soit en texte, soit en liste
export const toErrorList = (errors, fallback) => {
    if (Array.isArray(errors)) return errors.length ? errors : [fallback]
    return [errors || fallback]
}

// Texte brut d'un contenu HTML (description de l'éditeur), pour les cartes et les métadonnées
export const toPlainText = (html) => {
    if (!html) return ''
    const doc = new DOMParser().parseFromString(html, 'text/html')
    return (doc.body.textContent ?? '').replace(/\s+/g, ' ').trim()
}
