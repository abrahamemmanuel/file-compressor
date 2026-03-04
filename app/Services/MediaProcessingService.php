<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\{MediaProcessingInterface, MediaCompressionInterface};
use App\Jobs\BuildUploadChunks;
use Illuminate\Support\Str;
use Throwable;

class MediaProcessingService implements MediaProcessingInterface
{
    protected $compressionService;

    public function __construct(MediaCompressionInterface $compressionService)
    {
        $this->compressionService = $compressionService;
    }

    public function processChunks(array $data): void
    {
        try {
            $folderName = str_replace(' ', '_', $data['fileName']);
            $chunkFolder = storage_path(
                'app/' . config('services.client.default_folder') . '/' . $folderName
            );

            $chunk = $data['chunk']->storeAs(
                config('services.client.default_folder') . '/' . $folderName,
                $data['chunkIndex'] . '.' . $data['extension']
            );

            if ($data['chunkIndex'] === $data['totalChunks']) {
                BuildUploadChunks::dispatch(
                    $chunk,
                    $data['extension'],
                    $data['mimeType'],
                    $data['fileName'],
                    $data['chunkIndex'],
                    $data['totalChunks'],
                    $data['originUrl'],
                    $chunkFolder,
                    $folderName,
                    $data['originId'] ?? null,
                    $data['originUploadType'] ?? null,
                    $data['originTenantName'] ?? null,
                );
            }
        } catch (Throwable $e) {
            \Log::error($e);
            throw new \Exception(
                $e->getMessage(),
                is_int($e->getCode()) ? $e->getCode() : 0
            );
        }
    }

    public function generateFile(
        string $fileName,
        string $extension,
        string $mimeType,
        string $originUrl,
        string $file,
        string $compileFolder,
        ?int $originId,
        ?string $originUploadType,
        ?string $originTenantName,
    ): void {
        if (Str::startsWith($mimeType, 'image/')) {
            $this->compressionService->compressImage(
                $fileName,
                $extension,
                $mimeType,
                $originUrl,
                $file,
                $compileFolder,
                $originId,
                $originUploadType,
                $originTenantName,
            );
        } elseif (Str::startsWith($mimeType, 'video/')) {
            $this->compressionService->compressVideo(
                $fileName,
                $extension,
                $mimeType,
                $originUrl,
                $file,
                $compileFolder,
                $originId,
                $originUploadType,
                $originTenantName
            );
        } elseif (Str::startsWith($mimeType, 'audio/')) {
            $this->compressionService->compressAudio(
                $fileName,
                $extension,
                $mimeType,
                $originUrl,
                $file,
                $compileFolder,
                $originId,
                $originUploadType,
                $originTenantName
            );
        }
    }
}
