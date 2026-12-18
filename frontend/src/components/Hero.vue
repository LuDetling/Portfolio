<template>
    <section id="about" class="s-container hero">
        <div class="hero-text">
            <h1 class="s-h1 hero-name">Lucas Detling</h1>
            <p class="hero-role">Développeur fullstack PHP/Symfony &amp; Vue.js</p>
            <p class="s-lead">
                Je conçois des applications web sur-mesure, robustes et performantes. Qu’il s’agisse d’un outil
                métier complexe ou d’une interface intuitive, je m’attache à créer des solutions utiles, évolutives
                et bien construites.
            </p>
            <p class="hero-more">
                Diplômé d’un Master « Développeur d’application PHP/Symfony », j’ai acquis en alternance et en
                freelance une vision complète du cycle de développement, de l’architecture technique à la mise en
                production.
            </p>
            <div class="hero-actions">
                <router-link to="/projets" class="s-btn s-btn-primary">Voir mes projets</router-link>
                <router-link to="/#contact" class="s-btn s-btn-ghost">Me contacter</router-link>
            </div>
        </div>

        <div class="hero-visual">
            <a href="https://www.youtube.com/watch?v=68ugkg9RePc&list=RD68ugkg9RePc&start_radio=1" target="_blank"
                rel="noopener" class="hero-photo-link" title="Une petite surprise">
                <img src="@/assets/images/moi-bleu.png" alt="Photo de Lucas Detling" class="hero-photo">
            </a>
            <div class="hero-terminal" aria-hidden="true">
                <div class="hero-terminal-bar">
                    <span></span><span></span><span></span>
                </div>
<pre><span class="k">const</span> developpeur = {
  nom: <span class="s">'Lucas Detling'</span>,
  role: <span class="s">'Développeur web'</span>,
  skills: [<span class="s">'Symfony'</span>, <span class="s">'Vue.js'</span>, <span class="s">'PHP'</span>,
           <span class="s">'JavaScript'</span>, <span class="s">'PostgreSQL'</span>],
  education: <span class="s">'Master Développeur d’application PHP/Symfony'</span>,
}</pre>
            </div>
        </div>
    </section>
</template>

<style scoped lang="scss">
.hero {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 56px;
    padding-top: 96px;
    padding-bottom: 80px;
}

.hero-text {
    flex: 1 1 520px;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.hero-name {
    font-size: clamp(52px, 8vw, 80px);
    letter-spacing: -2px;
}

.hero-role {
    margin: 0;
    font-family: var(--s-font-title);
    font-size: clamp(22px, 2.6vw, 28px);
    line-height: 1.3;
    color: var(--s-blue);
}

.s-lead {
    max-width: 580px;
}

.hero-more {
    margin: 0;
    max-width: 580px;
    font-size: 16px;
    color: var(--s-faint);
}

.hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 8px;
}

.hero-visual {
    flex: 1 1 400px;
    min-width: 0;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
}

.hero-photo-link {
    position: relative;
    z-index: 1;
    margin-right: 32px;
    margin-bottom: -60px;
    border-radius: 50%;
}

.hero-photo {
    display: block;
    width: 180px;
    height: 180px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid var(--s-bg);
    box-shadow: 0 0 0 2px var(--s-green);
    transition: transform .3s ease;
}

.hero-photo-link:hover .hero-photo {
    transform: rotate(-4deg) scale(1.03);
}

.hero-terminal {
    width: 100%;
    background: var(--s-surface);
    border: 1px solid var(--s-border);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);

    pre {
        margin: 0;
        padding: 72px 24px 28px;
        font-family: var(--s-font-mono);
        font-size: 14px;
        line-height: 1.8;
        color: var(--s-text-soft);
        white-space: pre-wrap;
        overflow-x: auto;
    }

    .k {
        color: var(--s-pink);
    }

    .s {
        color: var(--s-green);
    }
}

.hero-terminal-bar {
    display: flex;
    gap: 8px;
    padding: 14px 18px;
    border-bottom: 1px solid var(--s-border);

    span {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #ff6b6b;

        &:nth-child(2) {
            background: #ffd166;
        }

        &:nth-child(3) {
            background: var(--s-green);
        }
    }
}

@media (max-width: 767px) {
    .hero {
        padding-top: 56px;
        gap: 40px;
    }

    .hero-visual {
        align-items: center;
    }

    .hero-photo-link {
        margin-right: 0;
    }

    .hero-photo {
        width: 140px;
        height: 140px;
    }

    .hero-terminal pre {
        font-size: 12px;
        padding-top: 64px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .hero-photo {
        transition: none;
    }
}
</style>
