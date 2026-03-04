<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\MediaCompressionInterface;
use App\Jobs\{
    CompressAudioJob,
    CompressGifJob,
    CompressImageJob,
    CompressVideoJob,
    SendCompressedData
};
use Exception;
use FFMpeg\FFMpeg;
use Throwable;

class MediaCompressionService implements MediaCompressionInterface
{
    protected $ffmpeg;

    public function __construct(FFMpeg $ffmpeg)
    {
        $this->ffmpeg = $ffmpeg;
    }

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
    ): void {
        if ($extension === 'gif') {
            $this->compressGif(
                $fileName,
                $originUrl,
                $file,
                $compileFolder,
                $originId,
                $originUploadType,
                $originTenantName
            );

            return;
        }
        try {
            CompressImageJob::dispatch(
                $file,
                $fileName,
                $extension,
                $mimeType,
                $compileFolder,
                $originUrl,
                $originId,
                $originUploadType,
                $originTenantName
            );
        } catch (Throwable $e) {
            throw new Exception(
                $e->getMessage(),
                is_int($e->getCode()) ? $e->getCode() : 0
            );
        }
    }

    public function compressVideo(
        string $fileName,
        string $extension,
        string $mimeType,
        string $originUrl,
        string $file,
        string $compileFolder,
        ?int $originId,
        ?string $originUploadType,
        ?string $originTenantName
    ): void {
        $compressedFileName = "{$compileFolder}/{$fileName}-compressed.{$extension}";
        try {
            CompressVideoJob::dispatch(
                $this->ffmpeg,
                $file,
                $fileName,
                $extension,
                $mimeType,
                $compileFolder,
                $compressedFileName,
                $originUrl,
                $originId,
                $originUploadType,
                $originTenantName
            );
        } catch (Throwable $e) {
            throw new Exception(
                $e->getMessage(),
                is_int($e->getCode()) ? $e->getCode() : 0
            );
        }
    }

    public function compressGif(
        string $fileName,
        string $originUrl,
        string $file,
        string $compileFolder,
        ?int $originId,
        ?string $originUploadType,
        ?string $originTenantName,
    ): void {
        $compressedFileName = "{$compileFolder}/{$fileName}-compressed.mp4";
        try {
            CompressGifJob::dispatch(
                $this->ffmpeg,
                $file,
                $fileName,
                $compileFolder,
                $compressedFileName,
                $originUrl,
                $originId,
                $originUploadType,
                $originTenantName
            );
        } catch (Throwable $e) {
            throw new Exception(
                $e->getMessage(),
                is_int($e->getCode()) ? $e->getCode() : 0
            );
        }
    }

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
    ): void {
        $compressedFileName = "{$compileFolder}/{$fileName}-compressed.mp3";
        try {
            CompressAudioJob::dispatch(
                $this->ffmpeg,
                $file,
                $fileName,
                $extension,
                $mimeType,
                $compileFolder,
                $compressedFileName,
                $originUrl,
                $originId,
                $originUploadType,
                $originTenantName
            );
        } catch (Throwable $e) {
            throw new Exception(
                $e->getMessage(),
                is_int($e->getCode()) ? $e->getCode() : 0
            );
        }
    }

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
    ): void {
        try {
            SendCompressedData::dispatch(
                compileFolder: $compileFolder,
                fileName: $fileName,
                extension: $extension,
                mimeType: $mimeType,
                originUrl: $originUrl,
                data: $compressedImageData['compressedData'],
                thumbnail: $compressedImageData['thumbnail'] ?? null,
                banner: $compressedImageData['banner'] ?? null,
                originId: $originId,
                originUploadType: $originUploadType,
                originTenantName: $originTenantName,
            );
        } catch (Throwable $e) {
            throw new Exception(
                $e->getMessage(),
                is_int($e->getCode()) ? $e->getCode() : 0
            );
        }
    }
}
