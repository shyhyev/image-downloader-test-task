<?php

namespace App\Controller;

use App\Request\DownloadImagesRequest;
use App\Service\ImageService;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

class ImageDownloaderController extends AbstractController
{
    public function __construct(
        private ImageService $imageService
    ) {}

    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        $images = $this->imageService->getSavedImages();

        return $this->render('image_downloader/index.html.twig', [
            'images' => $images,
        ]);
    }

    #[Route('/download-images', name: 'app_download_images', methods: ['POST'])]
    public function downloadImages(#[MapRequestPayload] DownloadImagesRequest $request): JsonResponse
    {
        try {
            $processedImages = $this->imageService->downloadAndProcessImages(
                $request->url,
                $request->minWidth,
                $request->minHeight,
                $request->text
            );

            return $this->json([
                'success' => true,
                'images' => $processedImages,
                'message' => sprintf('Processed %d images', count($processedImages))
            ]);
        } catch (Exception $e) {
            return $this->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    #[Route('/get-images', name: 'app_get_images', methods: ['GET'])]
    public function getImages(): JsonResponse
    {
        $images = $this->imageService->getSavedImages();

        return $this->json([
            'images' => $images
        ]);
    }
}
