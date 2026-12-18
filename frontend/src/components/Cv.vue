<script setup>
const cv = [
    {
        title: 'Développeur applications PHP / Symfony',
        date: '2023 — 2025',
        enterprise: 'Serval Agency',
        kind: 'Alternance',
        description: 'Création et maintenance de sites web avec le CMS Drupal, développement de modules personnalisés et création de patchs.',
        skills: ['Symfony', 'Drupal', 'jQuery', 'Twig', 'Bootstrap'],
    },
    {
        title: 'Master Développeur d’application PHP / Symfony',
        date: '2023 — 2025',
        enterprise: 'OpenClassrooms',
        kind: 'Diplôme bac +3/4',
        school: true,
        description: 'Projets pratiques, bonnes pratiques de développement, tests unitaires et intégration continue.',
        skills: ['Symfony', 'PHP', 'MySQL', 'PostgreSQL', 'API REST', 'PHPUnit', 'PHPStan'],
    },
    {
        title: 'Développeur web Vue.js',
        date: '2022 · 2 mois',
        enterprise: 'midi agency',
        kind: 'Freelance',
        description: 'Création d’un tableau de bord de streaming musical.',
        skills: ['Vue.js', 'JavaScript', 'HTML', 'Sass', 'API'],
    },
    {
        title: 'Développeur web',
        date: '2021 — 2022',
        enterprise: 'Serval Agency',
        kind: 'Alternance',
        description: 'Intégration et maintenance de sites web avec le CMS Drupal.',
        skills: ['Drupal', 'Twig', 'Sass', 'Bootstrap', 'jQuery'],
    },
    {
        title: 'Développeur web',
        date: '2021 — 2022',
        enterprise: 'OpenClassrooms',
        kind: 'Diplôme bac +2',
        school: true,
        description: 'Diplôme de niveau 5 (bac +2).',
        skills: ['HTML', 'CSS', 'JavaScript', 'Vue.js', 'Node.js', 'Git', 'MySQL', 'Prisma.io'],
    },
];
</script>

<template>
    <section id="parcours" class="s-container s-section">
        <div class="s-section-head">
            <div>
                <p class="s-eyebrow">02 — Parcours</p>
                <h2 class="s-h2">Expériences &amp; formations</h2>
            </div>
        </div>

        <ol class="timeline-list">
            <li v-for="(item, index) in cv" :key="index" class="timeline-row" :class="{ school: item.school }">
                <p class="timeline-date">{{ item.date }}</p>
                <div class="timeline-content">
                    <h3 class="timeline-title">{{ item.title }}</h3>
                    <p class="timeline-org">{{ item.enterprise }} · {{ item.kind }}</p>
                    <p class="timeline-desc">{{ item.description }}</p>
                    <ul class="timeline-skills" aria-label="Compétences">
                        <li v-for="skill in item.skills" :key="skill" class="s-chip s-chip-outline">{{ skill }}</li>
                    </ul>
                </div>
            </li>
        </ol>
    </section>
</template>

<style scoped lang="scss">
.timeline-list {
    margin: 0;
    padding: 0 0 0 28px;
    list-style: none;
    border-left: 2px solid var(--s-border);
    display: flex;
    flex-direction: column;
    gap: 44px;
}

.timeline-row {
    position: relative;
    display: grid;
    grid-template-columns: 160px 1fr;
    gap: 24px;

    // Pastille sur la ligne verticale
    &::before {
        content: '';
        position: absolute;
        left: -36px;
        top: 6px;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        background: var(--s-blue);
        box-shadow: 0 0 0 4px var(--s-bg);
    }

    &.school::before {
        background: var(--s-green);
    }
}

.timeline-date {
    margin: 0;
    font-family: var(--s-font-mono);
    font-size: 14px;
    color: var(--s-faint);
}

.timeline-title {
    margin: 0;
    font-family: var(--s-font-title);
    font-size: 21px;
    line-height: 1.3;
    font-weight: 700;
    color: var(--s-text);
}

.timeline-org {
    margin: 4px 0 0;
    font-size: 15px;
    color: var(--s-blue);

    .school & {
        color: var(--s-green);
    }
}

.timeline-desc {
    margin: 10px 0 0;
    max-width: 680px;
    font-size: 15px;
    color: var(--s-muted);
}

.timeline-skills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin: 14px 0 0;
    padding: 0;
    list-style: none;
}

@media (max-width: 767px) {
    .timeline-list {
        padding-left: 22px;
    }

    .timeline-row {
        grid-template-columns: 1fr;
        gap: 6px;

        &::before {
            left: -30px;
        }
    }
}
</style>
