<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Interfaces\MediaCompressionInterface;
use App\Traits\JobQueueTrait;
use Exception;
use FFMpeg\FFMpeg;
use FFMpeg\Format\Video\X264;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use ProtoneMedia\LaravelFFMpeg\Exporters\EncodingException;

class CompressVideoJob implements ShouldQueue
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
        public FFMPEG $ffmpeg,
        public string $file,
        public string $fileName,
        public string $extension,
        public string $mimeType,
        public string $compileFolder,
        public string $compressedFileName,
        public string $originUrl,
        public ?string $originId,
        public ?string $originUploadType,
        public ?string $originTenantName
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
            $video = $this->ffmpeg->open($this->file);
            $outputFormat = new X264('aac', 'libx264');
            $outputFormat->setKiloBitrate(config('services.compression.video.low_bit'));
            $outputFormat->setPasses(2);
            $outputFormat->on('progress', function ($video, $format, $percentage) { // phpcs:ignore
                \Log::info(
                    sprintf(
                        "Compression progress for file %s: %d%%",
                        $this->fileName,
                        $percentage
                    )
                );
            });
            $video->save($outputFormat, $this->compressedFileName);
            $screenShots = $this->generateVideoScreenShots($video, $this->compileFolder);
            // Remove the temporary file
            // unlink($this->file);

            $compressedData = [
                'compressedData' => $this->compressedFileName,
                'banner' => $screenShots['banner'],
                'thumbnail' => $screenShots['thumbnail'],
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
                $this->originTenantName
            );
        } catch (EncodingException $e) {
            if (file_exists($this->compileFolder) && is_dir($this->compileFolder)) {
                // $this->deleteDirectory($this->compileFolder);
            }

            throw new Exception(
                $e->getErrorOutput(),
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
