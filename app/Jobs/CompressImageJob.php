<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Interfaces\MediaCompressionInterface;
use App\Traits\JobQueueTrait;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Intervention\Image\Facades\Image;
use Throwable;

class CompressImageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use JobQueueTrait;
    use Queueable;
    use SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(
        public string $file,
        public string $fileName,
        public string $extension,
        public string $mimeType,
        public string $compileFolder,
        public string $originUrl,
        public ?string $originId,
        public ?string $originUploadType,
        public ?string $originTenantName,
    ) {
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(MediaCompressionInterface $mediaCompression): void
    {
        try {
            $image = Image::make($this->file);

            $thumbnail = clone $image;
            $thumbnail = $thumbnail->resize(100, 100, function ($constraint) {
                $constraint->aspectRatio();
            });

            $thumbnailPath = "{$this->compileFolder}/{$this->fileName}-thumbnail.{$this->extension}";
            file_put_contents(
                $thumbnailPath,
                $thumbnail->encode($this->extension, config('services.compression.image.high_res'))
            );

            $qualityOffset = config('services.compression.image.low_res') / 100;
            $compressed = $image->resize($image->width() * $qualityOffset, null, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });

            $compressedPath = "{$this->compileFolder}/{$this->fileName}-compressed.{$this->extension}";
            file_put_contents(
                $compressedPath,
                $compressed->encode($this->extension, config('services.compression.image.low_res'))
            );

            $compressedData = [
                'thumbnail' => $thumbnailPath,
                'compressedData' => $compressedPath
            ];

            $mediaCompression->sendCompressionData(
                $this->fileName,
                $this->extension,
                $this->mimeType,
                $this->compileFolder,
                $compressedData,
                $this->originUrl,
                $this->originId,
                $this->originUploadType,
                $this->originTenantName,
            );
        } catch (Throwable $e) {
            if (file_exists($this->compileFolder) && is_dir($this->compileFolder)) {
                // $this->deleteDirectory($this->compileFolder);
            }

            throw new Exception(
                $e->getMessage(),
                is_int($e->getCode()) ? $e->getCode() : 0
            );
        }
    }

    public function failed(): void
    {
        if (file_exists($this->compileFolder) && is_dir($this->compileFolder)) {
            // $this->deleteDirectory($this->compileFolder);
        }
        $this->throwWebhook(
            $this->originUrl,
            $this->fileName,
            (int)$this->originId,
            false,
            $this->originTenantName
        );
    }
}
