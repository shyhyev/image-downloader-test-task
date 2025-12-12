<?php

namespace App\Service;

use DOMDocument;
use DOMXPath;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ImageService
{
    private string $storageDir;

    public function __construct(#[Autowire('%kernel.project_dir%')] string $projectDir)
    {
        $this->storageDir = $projectDir . '/public/uploads/images';

        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0777, true);
        }
    }

    public function downloadAndProcessImages(
        string $pageUrl,
        int $minWidth,
        int $minHeight,
        string $text
    ): array {
        $imageUrls = $this->extractImageUrls($pageUrl);
        $processedImages = [];

        foreach ($imageUrls as $imageUrl) {
            try {
                $imageData = $this->downloadImage($imageUrl);
                if (!$imageData) {
                    continue;
                }

                $image = imagecreatefromstring($imageData);
                if (!$image) {
                    continue;
                }

                $width = imagesx($image);
                $height = imagesy($image);

                if ($width < $minWidth || $height < $minHeight) {
                    unset($image);
                    continue;
                }

                $processedImage = $this->processImage($image, $text);
                unset($image);

                if ($processedImage) {
                    $processedImages[] = $processedImage;
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        return $processedImages;
    }

    private function extractImageUrls(string $pageUrl): array
    {
        $html = @file_get_contents($pageUrl, false, stream_context_create([
            'http' => [
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'timeout' => 10,
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ]
        ]));

        if (!$html) {
            throw new \Exception('Failed to fetch page content');
        }

        $dom = new DOMDocument();
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);

        $imageNodes = $xpath->query('//img[@src]');
        $imageUrls = [];

        foreach ($imageNodes as $node) {
            $src = $node->getAttribute('src');
            $absoluteUrl = $this->makeAbsoluteUrl($src, $pageUrl);

            if ($absoluteUrl && $this->isValidImageUrl($absoluteUrl)) {
                $imageUrls[] = $absoluteUrl;
            }
        }

        return array_unique($imageUrls);
    }

    private function makeAbsoluteUrl(string $url, string $baseUrl): string
    {
        if (parse_url($url, PHP_URL_SCHEME) !== null) {
            return $url;
        }

        $base = parse_url($baseUrl);

        if ($url[0] === '/') {
            if (isset($url[1]) && $url[1] === '/') {
                return $base['scheme'] . ':' . $url;
            }
            return $base['scheme'] . '://' . $base['host'] . $url;
        }

        $path = isset($base['path']) ? $base['path'] : '/';
        $path = rtrim(dirname($path), '/') . '/';

        return $base['scheme'] . '://' . $base['host'] . $path . $url;
    }

    private function isValidImageUrl(string $url): bool
    {
        $extension = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        return in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
    }

    private function downloadImage(string $url): ?string
    {
        $context = stream_context_create([
            'http' => [
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'timeout' => 10,
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ]
        ]);

        $imageData = @file_get_contents($url, false, $context);
        return $imageData ?: null;
    }

    private function processImage($sourceImage, string $text): ?string
    {
        $sourceWidth = imagesx($sourceImage);
        $sourceHeight = imagesy($sourceImage);

        $targetHeight = 200;
        $targetWidth = 200;

        $ratio = $targetHeight / $sourceHeight;
        $scaledWidth = (int) ($sourceWidth * $ratio);

        $scaledImage = imagecreatetruecolor($scaledWidth, $targetHeight);
        imagecopyresampled(
            $scaledImage,
            $sourceImage,
            0, 0, 0, 0,
            $scaledWidth,
            $targetHeight,
            $sourceWidth,
            $sourceHeight
        );

        $finalImage = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = imagecolorallocate($finalImage, 255, 255, 255);
        imagefill($finalImage, 0, 0, $white);

        $cropX = ($scaledWidth > $targetWidth) ? (int) (($scaledWidth - $targetWidth) / 2) : 0;

        imagecopy(
            $finalImage,
            $scaledImage,
            0, 0,
            $cropX, 0,
            min($scaledWidth, $targetWidth),
            $targetHeight
        );

        unset($scaledImage);

        if (!empty($text)) {
            $textColor = imagecolorallocate($finalImage, 255, 255, 255);
            $backgroundColor = imagecolorallocate($finalImage, 0, 0, 0);

            $fontSize = 5;
            $textWidth = imagefontwidth($fontSize) * strlen($text);
            $textHeight = imagefontheight($fontSize);

            $x = (int) (($targetWidth - $textWidth) / 2);
            $y = (int) (($targetHeight - $textHeight) / 2);

            imagefilledrectangle(
                $finalImage,
                $x - 5,
                $y - 5,
                $x + $textWidth + 5,
                $y + $textHeight + 5,
                $backgroundColor
            );

            imagestring($finalImage, $fontSize, $x, $y, $text, $textColor);
        }

        $filename = uniqid('img_', true) . '.jpg';
        $filepath = $this->storageDir . '/' . $filename;

        if (imagejpeg($finalImage, $filepath, 90)) {
            unset($finalImage);
            
            return '/uploads/images/' . $filename;
        }

        unset($finalImage);
        
        return null;
    }

    public function getSavedImages(): array
    {
        if (!is_dir($this->storageDir)) {
            return [];
        }

        $files = glob($this->storageDir . '/*.{jpg,jpeg,png,gif}', GLOB_BRACE);
        $images = [];

        foreach ($files as $file) {
            $filename = basename($file);
            $images[] = '/uploads/images/' . $filename;
        }

        usort($images, function ($a, $b) {
            $fileA = $this->storageDir . '/' . basename($a);
            $fileB = $this->storageDir . '/' . basename($b);
            return filemtime($fileB) - filemtime($fileA);
        });

        return $images;
    }
}
