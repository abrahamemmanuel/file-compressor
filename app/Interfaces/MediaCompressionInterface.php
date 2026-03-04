<?php

declare(strict_types=1);

namespace App\Interfaces;

interface MediaCompressionInterface
{
    public function compressImage(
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

    public function compressVideo(
        string $fileName,
        string $extension,
        string $mimeType,
        string $originUrl,
        string $file,
        string $compileFolder,
        ?int $originId,
        ?string $originUploadType,
        ?string $originTenantName,
    ): void;

    public function compressAudio(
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

    public function sendCompressionData(
        string $fileName,
        string $extension,
        string $mimeType,
        string $compileFolder,
        array $compressedImageData,
        string $originUrl,
        ?string $originId,
        ?string $originUploadType,
        ?string $originTenantName,
    ): void;
}
