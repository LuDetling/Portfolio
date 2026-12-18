<?php

namespace App\Service;

use Cloudinary\Api\Upload\UploadApi;
use Cloudinary\Configuration\Configuration;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Centralise l'upload et la suppression des images de projets (Cloudinary).
 * Gère aussi les anciennes images stockées en local (nom de fichier seul).
 */
class UploaderHelper
{
    private const MAX_SIZE = 10 * 1024 * 1024; // 10 Mo

    private UploadApi $uploadApi;

    public function __construct(
        string $cloudinaryUrl,
        #[Autowire('%kernel.project_dir%')] private string $projectDir,
        private LoggerInterface $logger,
    ) {
        Configuration::instance($cloudinaryUrl);
        $this->uploadApi = new UploadApi();
    }

    /**
     * Envoie l'image sur Cloudinary et retourne son URL publique (https).
     *
     * @throws \InvalidArgumentException si le fichier n'est pas une image valide
     */
    public function uploadImage(UploadedFile $file): string
    {
        if (!$file->isValid()) {
            throw new \InvalidArgumentException('Le fichier n\'a pas pu être envoyé.');
        }
        if (!str_starts_with((string) $file->getMimeType(), 'image/')) {
            throw new \InvalidArgumentException(sprintf('"%s" n\'est pas une image.', $file->getClientOriginalName()));
        }
        if ($file->getSize() > self::MAX_SIZE) {
            throw new \InvalidArgumentException(sprintf('"%s" dépasse 10 Mo.', $file->getClientOriginalName()));
        }

        $upload = $this->uploadApi->upload($file->getRealPath(), ['folder' => 'portfolio/projects']);

        return $upload['secure_url'];
    }

    /**
     * Supprime une image, qu'elle soit sur Cloudinary (URL) ou en local (ancien format).
     * N'échoue jamais : une image orpheline ne doit pas bloquer la suppression d'un projet.
     */
    public function deleteImage(?string $pathOrUrl): void
    {
        if (!$pathOrUrl) {
            return;
        }

        try {
            if (str_starts_with($pathOrUrl, 'http')) {
                $publicId = $this->extractPublicId($pathOrUrl);
                if ($publicId) {
                    $this->uploadApi->destroy($publicId);
                }

                return;
            }

            (new Filesystem())->remove($this->projectDir . '/public/uploads/projects/' . basename($pathOrUrl));
        } catch (\Throwable $e) {
            $this->logger->warning('Suppression d\'image impossible : ' . $e->getMessage(), ['image' => $pathOrUrl]);
        }
    }

    /**
     * https://res.cloudinary.com/<cloud>/image/upload/v123/<public_id>.<ext> -> <public_id>
     */
    private function extractPublicId(string $url): ?string
    {
        if (!preg_match('#/upload/(?:[^/]+/)*?(?:v\d+/)?([^?]+?)\.[a-z0-9]+(?:\?.*)?$#i', $url, $matches)) {
            return null;
        }

        return $matches[1];
    }
}
