<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\ProjectImage;
use App\Form\ProjectType;
use App\Repository\ProjectRepository;
use App\Service\ProjectSlugger;
use App\Service\UploaderHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class ProjectController extends AbstractController
{
    private const PER_PAGE = 6;

    public function __construct(
        private ProjectRepository $projectRepository,
        private EntityManagerInterface $entityManager,
        private UploaderHelper $uploader,
        private ProjectSlugger $slugger,
    ) {
    }

    #[Route('/api/projects', name: 'api_projects', methods: ['GET'])]
    public function getProjects(Request $request): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $total = $this->projectRepository->count();

        $projects = $this->projectRepository->findBy(
            [],
            ['id' => 'DESC'],
            self::PER_PAGE,
            ($page - 1) * self::PER_PAGE
        );

        return $this->json(data: [
            'projects' => $projects,
            'total' => $total,
            'pages' => (int) ceil($total / self::PER_PAGE),
        ], context: ['groups' => ['projets']]);
    }

    #[Route('/api/project/{id}', name: 'api_project', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function getProject(int $id): JsonResponse
    {
        $project = $this->projectRepository->find($id);
        if (!$project) {
            return $this->json(['message' => 'Project not found'], 404);
        }

        return $this->json($project, context: ['groups' => ['projets']]);
    }

    // Page projet publique : /projets/{slug} (au moins une lettre, pour ne pas confondre avec un id)
    #[Route('/api/project/{slug}', name: 'api_project_by_slug', methods: ['GET'], requirements: ['slug' => '[a-z0-9-]*[a-z][a-z0-9-]*'], priority: -1)]
    public function getProjectBySlug(string $slug): JsonResponse
    {
        $project = $this->projectRepository->findOneBy(['slug' => $slug]);
        if (!$project) {
            return $this->json(['message' => 'Project not found'], 404);
        }

        return $this->json($project, context: ['groups' => ['projets']]);
    }

    #[Route('/api/project/create', name: 'api_project_create', methods: ['POST'])]
    public function createProject(Request $request): JsonResponse
    {
        $picture = $request->files->get('picture');
        if (!$picture instanceof UploadedFile) {
            return $this->json(['errors' => 'L\'image principale est obligatoire.'], 400);
        }

        $project = new Project();
        $uploaded = [];

        try {
            $pictureUrl = $this->uploader->uploadImage($picture);
            $uploaded[] = $pictureUrl;
            $project->setPicture($pictureUrl);

            $uploaded = array_merge($uploaded, $this->addNewImages($project, $request, 0));
        } catch (\InvalidArgumentException $e) {
            $this->cleanup($uploaded);

            return $this->json(['errors' => $e->getMessage()], 400);
        }

        $form = $this->createForm(ProjectType::class, $project);
        $form->submit($this->formData($request, $pictureUrl));

        if (!$form->isValid()) {
            $this->cleanup($uploaded);

            return $this->json([
                'errors' => $this->formErrors($form),
            ], 400);
        }

        $this->slugger->assign($project, $request->request->get('slug'));
        $this->entityManager->persist($project);
        $this->entityManager->flush();

        return $this->json([
            'message' => 'Project created successfully',
            'code' => 201,
            'slug' => $project->getSlug(),
        ], 201);
    }

    #[Route('/api/project/{id}', name: 'api_project_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function deleteProject(int $id): JsonResponse
    {
        $project = $this->projectRepository->find($id);
        if (!$project) {
            return $this->json(['message' => 'Project not found'], 404);
        }

        $files = [$project->getPicture()];
        foreach ($project->getImages() as $image) {
            $files[] = $image->getPath();
        }

        // Les ProjectImage sont supprimées en cascade (voir Project::$images)
        $this->entityManager->remove($project);
        $this->entityManager->flush();

        $this->cleanup($files);

        return $this->json(['message' => 'Project deleted successfully'], 200);
    }

    /**
     * Champs multipart attendus :
     * - picture (fichier, optionnel) : nouvelle image principale
     * - keptImages (JSON, optionnel) : ids des images existantes à garder, dans l'ordre voulu.
     *   Les images absentes de la liste sont supprimées. Si le champ est absent, on ne touche pas au carrousel.
     * - images[] (fichiers, optionnel) : nouvelles images ajoutées à la fin du carrousel
     */
    #[Route('/api/project/{id}', name: 'api_project_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function updateProject(Request $request, int $id): JsonResponse
    {
        $project = $this->projectRepository->find($id);
        if (!$project) {
            return $this->json(['message' => 'Project not found'], 404);
        }

        $oldPicture = $project->getPicture();
        $pictureUrl = $oldPicture;
        $uploaded = [];
        $toDelete = [];

        try {
            $picture = $request->files->get('picture');
            if ($picture instanceof UploadedFile) {
                $pictureUrl = $this->uploader->uploadImage($picture);
                $uploaded[] = $pictureUrl;
            }

            $position = 0;
            if ($request->request->has('keptImages')) {
                $keptIds = array_map('intval', json_decode($request->request->get('keptImages'), true) ?? []);

                foreach ($project->getImages()->toArray() as $image) {
                    $index = array_search($image->getId(), $keptIds, true);
                    if ($index === false) {
                        $toDelete[] = $image->getPath();
                        $project->removeImage($image);
                    } else {
                        $image->setPosition($index);
                    }
                }
                $position = count($keptIds);
            } else {
                foreach ($project->getImages() as $image) {
                    $position = max($position, $image->getPosition() + 1);
                }
            }

            $uploaded = array_merge($uploaded, $this->addNewImages($project, $request, $position));
        } catch (\InvalidArgumentException $e) {
            $this->cleanup($uploaded);

            return $this->json(['errors' => $e->getMessage()], 400);
        }

        $form = $this->createForm(ProjectType::class, $project);
        $form->submit($this->formData($request, $pictureUrl));

        if (!$form->isValid()) {
            $this->cleanup($uploaded);

            return $this->json([
                'errors' => $this->formErrors($form),
            ], 400);
        }

        // Adresse inchangée sauf si l'admin en demande une autre (les liens partagés restent valides)
        $this->slugger->assign($project, $request->request->get('slug'));
        $this->entityManager->flush();

        if ($pictureUrl !== $oldPicture) {
            $toDelete[] = $oldPicture;
        }
        $this->cleanup($toDelete);

        return $this->json([
            'message' => 'Project updated successfully',
            'code' => 200,
            'slug' => $project->getSlug(),
        ], 200);
    }

    private function formData(Request $request, string $pictureUrl): array
    {
        return [
            'title' => $request->request->get('title'),
            'description' => $request->request->get('description'),
            'shortDescription' => $request->request->get('shortDescription'),
            'link' => $request->request->get('link') ?: null,
            'tags' => json_decode($request->request->get('tags') ?? '[]', true) ?? [],
            'picture' => $pictureUrl,
        ];
    }

    /**
     * Envoie les fichiers images[] sur Cloudinary et les ajoute au projet.
     *
     * @return string[] URLs envoyées (pour pouvoir les supprimer en cas d'erreur)
     */
    private function addNewImages(Project $project, Request $request, int $position): array
    {
        $urls = [];
        $files = $request->files->all('images');

        try {
            foreach ($files as $file) {
                if (!$file instanceof UploadedFile) {
                    continue;
                }
                $url = $this->uploader->uploadImage($file);
                $urls[] = $url;

                $project->addImage(
                    (new ProjectImage())
                        ->setPath($url)
                        ->setPosition($position++)
                );
            }
        } catch (\InvalidArgumentException $e) {
            $this->cleanup($urls);
            throw $e;
        }

        return $urls;
    }

    /**
     * Erreurs du formulaire en liste lisible : ["Description courte : …", …]
     *
     * @return string[]
     */
    private function formErrors(FormInterface $form): array
    {
        $labels = [
            'title' => 'Titre',
            'description' => 'Description',
            'shortDescription' => 'Description courte',
            'link' => 'Lien',
            'picture' => 'Image principale',
            'tags' => 'Tags',
        ];

        $errors = [];
        foreach ($form->getErrors(true) as $error) {
            $field = $error->getOrigin()?->getName();
            $label = $labels[$field] ?? null;
            $errors[] = ($label && $field !== $form->getName() ? $label . ' : ' : '') . $error->getMessage();
        }

        return $errors;
    }

    private function cleanup(array $files): void
    {
        foreach ($files as $file) {
            $this->uploader->deleteImage($file);
        }
    }
}
