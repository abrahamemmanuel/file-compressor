<?php

declare(strict_types=1);

namespace App\Traits;

use Exception;
use FFMpeg\Coordinate\TimeCode;
use FFMpeg\Exception\RuntimeException;
use FFMpeg\Media\Video;
use Illuminate\Support\Facades\Http;
use Intervention\Image\ImageManagerStatic as Image;

trait JobQueueTrait
{
    private function throwWebhook(
        string $originUrl,
        string $fileName,
        int $originId,
        bool $status,
        ?string $tenantName = null
    ) {
        $secret = config('services.client.secret_key');
        $webhook_url = config('services.client.webhook_url');

        $response = Http::withToken($secret)
            ->retry(2, 30)
            ->timeout(30)
            ->accept('application/json')
            ->post("{$originUrl}{$webhook_url}?TENANT={$tenantName}", [
                'fileName' => $fileName,
                'attachmentId' => $originId,
                'status' => $status,
            ]);

        if ($response->failed()) {
            throw new Exception('Problem sending hook' . $response->status());
        }
    }

    private function generateVideoScreenShots(Video $video, string $compileFolder)
    {
        try {
            $bannerFramePath = "{$compileFolder}/banner.jpg";
            $thumbnailFramePath = "{$compileFolder}/thumbnail.jpg";
            $screenshotTime = 2;

            $streams = $video->getStreams();

            if (!$streams) {
                $screenshotTime = 0;
            } else {
                foreach ($streams as $stream) {
                    if (
                        $stream->has('duration') &&
                        $duration = $stream->get('duration') < $screenshotTime
                    ) {
                        $screenshotTime = ceil($duration / $screenshotTime);
                    }
                    break;
                }
            }

            // Extract a frame
            $frame = $video->frame(TimeCode::fromSeconds($screenshotTime));
            $frame->save($bannerFramePath);

            $image = Image::make(file_get_contents($bannerFramePath));

            $videoThumbnail = clone $image;
            $videoThumbnail = $videoThumbnail->resize(100, null, function ($constraint) {
                $constraint->aspectRatio();
            });
            file_put_contents(
                $thumbnailFramePath,
                $videoThumbnail->encode('jpg', config('services.compression.image.high_res'))
            );

            $compressedVideoBanner = $image->resize(null, 480, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });
            file_put_contents(
                $bannerFramePath,
                $compressedVideoBanner->encode('jpg', config('services.compression.image.medium_res'))
            );

            return [
                'banner' => $bannerFramePath,
                'thumbnail' => $thumbnailFramePath
            ];
        } catch (RuntimeException $e) {
            throw new Exception(
                $e->getMessage(),
                is_int($e->getCode()) ? $e->getCode() : 0
            );
        }
    }

    private function deleteDirectory(string $directory): void
    {
        $files = glob($directory . '/*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        $folders = glob($directory . '/*', GLOB_ONLYDIR);
        foreach ($folders as $folder) {
            $this->deleteDirectory($folder);
        }
        rmdir($directory);
    }
}
