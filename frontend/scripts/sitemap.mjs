// Génère le sitemap avec toutes les pages projets, à partir de l'API.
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

    const urls = ['/', '/projets', ...projects.map((p) => `/projets/${p.id}`)];
    const xml = `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
${urls.map((u) => `  <url>\n    <loc>${SITE_URL}${u}</loc>\n  </url>`).join('\n')}
</urlset>
`;
    fs.mkdirSync(outDir, { recursive: true });
    fs.writeFileSync(path.join(outDir, 'sitemap.xml'), xml);
    console.log(`sitemap.xml : ${urls.length} pages (${projects.length} projets) -> ${outDir}`);
} catch (error) {
    console.warn(`sitemap.xml non régénéré (${error.message}) : celui de public/ est conservé.`);
}
