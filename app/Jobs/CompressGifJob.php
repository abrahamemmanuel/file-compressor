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

class CompressGifJob implements ShouldQueue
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
        public string $compileFolder,
        public string $compressedFileName,
        public string $originUrl,
        public ?string $originId,
        public ?string $originUploadType,
        public ?string $originTenantName
    ) {
    }

    public function handle(MediaCompressionInterface $mediaCompression): void
    {
        $extension = 'mp4';
        $mimeType = 'video/mp4';
        try {
            $video = $this->ffmpeg->open($this->file);
            $outputFormat = new X264('libmp3lame', 'libx264');
            $outputFormat->setAdditionalParameters([
                '-movflags', 'faststart',
                '-pix_fmt', 'yuv420p',
                '-vf', 'scale=trunc(iw/2)*2:trunc(ih/2)*2', // add this filter to ensure width is divisible by 2
                '-preset', 'veryslow',
                '-b:v', '500k',
            ]);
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
                $extension,
                $mimeType,
                $this->compileFolder,
                $compressedData,
                $this->originUrl,
                $this->originId,
                $this->originUploadType,
                $this->originTenantName,
            );
        } catch (EncodingException $e) {
            if (file_exists($this->compileFolder) && is_dir($this->compileFolder)) {
                $this->deleteDirectory($this->compileFolder);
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
