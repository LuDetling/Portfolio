<?php

namespace App\Service;

use App\Entity\Project;
use App\Repository\ProjectRepository;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Slug d'un projet pour son adresse : /projets/{slug}.
 * - minuscules, sans accents, mots séparés par des tirets ;
 * - jamais uniquement des chiffres (ces adresses restent celles des anciens ids) ;
 * - unique : « -2 », « -3 »… si un autre projet l'utilise déjà.
 */
class ProjectSlugger
{
    public function __construct(private ProjectRepository $projectRepository)
    {
    }

    public static function slugify(string $text): string
    {
        $slug = (new AsciiSlugger('fr'))->slug($text)->lower()->toString();
        $slug = trim(substr($slug, 0, 120), '-');

        if ($slug === '') {
            return 'projet';
        }

        return ctype_digit(str_replace('-', '', $slug)) ? 'projet-'.$slug : $slug;
    }

    /**
     * Donne au projet le slug demandé (champ « Adresse » de l'admin), sinon garde le sien,
     * sinon le calcule depuis le titre.
     */
    public function assign(Project $project, ?string $requested = null): void
    {
        $requested = trim((string) $requested);
        $base = self::slugify($requested !== '' ? $requested : ($project->getSlug() ?: (string) $project->getTitle()));

        $slug = $base;
        for ($i = 2; $this->isTaken($slug, $project); ++$i) {
            $slug = $base.'-'.$i;
        }

        $project->setSlug($slug);
    }

    private function isTaken(string $slug, Project $project): bool
    {
        $other = $this->projectRepository->findOneBy(['slug' => $slug]);

        return $other !== null && $other->getId() !== $project->getId();
    }
}
