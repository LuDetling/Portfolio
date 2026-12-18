import DOMPurify from 'dompurify'

// Nettoie le HTML venant de l'éditeur avant un v-html (protection XSS)
export const sanitize = (html) => DOMPurify.sanitize(html ?? '')

// Idem, en retirant aussi les styles en ligne (couleurs et fonds collés depuis l'éditeur)
// pour que le texte suive la charte du site
export const sanitizeContent = (html) =>
    DOMPurify.sanitize((html ?? '').replace(/&nbsp;/g, ' '), { FORBID_ATTR: ['style', 'class'] })
