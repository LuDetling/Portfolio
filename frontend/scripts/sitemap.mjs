// Génère le sitemap avec toutes les pages projets, à partir de l'API.
// Au build, ajoute aussi à _redirects des 301 des anciennes adresses (/projets/{id}) vers /projets/{slug}.
// Usage : node scripts/sitemap.mjs [dossier de sortie]  (dist par défaut, lancé après vite build)
// Si l'API ne répond pas, le build continue avec le sitemap de public/ (copié tel quel dans dist).
import fs from 'node:fs';
import path from 'node:path';
import { loadEnv } from 'vite';

const SITE_URL = 'https://lucas-detling.com';
const outDir = process.argv[2] || 'dist';
const apiUrl = process.env.VITE_API_URL || loadEnv('production', process.cwd()).VITE_API_URL;

const getPage = async (page) => {
    const response = await fetch(`${apiUrl}/projects?page=${page}`, { signal: AbortSignal.timeout(15000) });
    if (!response.ok) throw new Error(`API ${response.status}`);
    return response.json();
};

try {
    if (!/^https?:\/\//.test(apiUrl || '')) throw new Error(`VITE_API_URL absolue attendue, reçu « ${apiUrl} »`);
    const first = await getPage(1);
    const others = await Promise.all(Array.from({ length: Math.max(0, (first.pages || 1) - 1) }, (_, i) => getPage(i + 2)));
    const projects = [first, ...others].flatMap((page) => page.projects || []);

    const urls = ['/', '/projets', ...projects.map((p) => `/projets/${p.slug ?? p.id}`)];
    const xml = `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
${urls.map((u) => `  <url>\n    <loc>${SITE_URL}${u}</loc>\n  </url>`).join('\n')}
</urlset>
`;
    fs.mkdirSync(outDir, { recursive: true });
    fs.writeFileSync(path.join(outDir, 'sitemap.xml'), xml);
    console.log(`sitemap.xml : ${urls.length} pages (${projects.length} projets) -> ${outDir}`);

    // Redirections permanentes des anciennes adresses par id (uniquement dans le build, avant la règle /projets/*)
    const redirectsFile = path.join(outDir, '_redirects');
    if (outDir !== 'public' && fs.existsSync(redirectsFile)) {
        const moved = projects.filter((p) => p.slug).map((p) => `/projets/${p.id}   /projets/${p.slug}   301`);
        const rules = fs.readFileSync(redirectsFile, 'utf8');
        if (moved.length && !rules.includes(moved[0])) {
            fs.writeFileSync(redirectsFile, `# Anciennes adresses des projets (générées au build)\n${moved.join('\n')}\n\n${rules}`);
            console.log(`_redirects : ${moved.length} redirections /projets/{id} -> /projets/{slug}`);
        }
    }
} catch (error) {
    console.warn(`sitemap.xml non régénéré (${error.message}) : celui de public/ est conservé.`);
}
