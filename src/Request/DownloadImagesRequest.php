<?php

namespace App\Request;

use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;
use Symfony\Component\Validator\Constraints\Url;

class DownloadImagesRequest
{
    public function __construct(
        #[NotBlank]
        #[Url]
        public readonly string $url,
        #[PositiveOrZero]
        public readonly int $minWidth,
        #[PositiveOrZero]
        public readonly int $minHeight,
        public readonly string $text = ''
    ) {}
}