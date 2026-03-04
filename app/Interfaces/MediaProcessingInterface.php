<?php

declare(strict_types=1);

namespace App\Interfaces;

interface MediaProcessingInterface
{
    public function processChunks(array $data): void;

    public function generateFile(
        string $fileName,
        string $extension,
        string $mimeType,
        string $originUrl,
        string $file,
        string $compileFolder,
        ?int $originId,
        ?string $originUploadType,
        ?string $originTenantName
    ): void;
}
