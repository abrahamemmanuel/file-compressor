<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Traits\JobQueueTrait;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Throwable;
use App\Services\AWSUploadService;

class SendCompressedData implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use JobQueueTrait;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $compileFolder,
        public string $fileName,
        public string $extension,
        public string $mimeType,
        public string $originUrl,
        public int $originId,
        public string $originUploadType,
        public string $data,
        public ?string $banner = null,
        public ?string $thumbnail = null,
        public ?string $originTenantName = null
    ) {
    }

    public function handle(): void
    {
        $fileSize = $this->getFileSize();
        $chunkSize = 10 * 1024 * 1024;
        $numChunks = ceil($fileSize / $chunkSize);
        $secret = config('services.client.secret_key');
        $originEndpoint = config('services.client.origin_url');

        try {
            $file = fopen($this->data, 'rb');
            if (!$file) {
                throw new Exception('Failed to open file');
            }
            $file = file_get_contents($this->data);
            AWSUploadService::upload($file, $this->originUrl, $this->mimeType, $this->originId);
            return;
            for ($i = 0; $i < $numChunks; $i++) {
                $offset = $i * $chunkSize;
                $chunkSizeActual = ($i == $numChunks - 1) ? ($fileSize - $offset) : $chunkSize;
                fseek($file, $offset);
                $chunk = fread($file, $chunkSizeActual);
                $response = Http::withToken($secret)
                    ->attach('chunk', $chunk, $this->fileName)
                    ->when(!is_null($this->banner), function ($request) {
                        return $request->attach('banner', file_get_contents($this->banner), $this->fileName);
                    })
                    ->when(!is_null($this->thumbnail), function ($request) {
                        return $request->attach('thumbnail', file_get_contents($this->thumbnail), $this->fileName);
                    })
                    ->retry(2, 30)
                    ->timeout(3600)
                    ->accept('application/json')
                    ->post("{$this->originUrl}{$originEndpoint}?TENANT={$this->originTenantName}", [
                        'chunkIndex' => $i,
                        'totalChunks' => $numChunks,
                        'fileName' => $this->fileName,
                        'fileSize' => $fileSize,
                        'extension' => $this->extension,
                        'mimeType' => $this->mimeType,
                        'attachmentId' => $this->originId,
                        'uploadType' => $this->originUploadType,
                    ]);

                if ($response->failed()) {
                    throw new Exception('Failed to upload chunk ' . $i . ': ' . $response->status());
                }
            }

            return;
        } catch (RequestException $exception) {
            if ($exception->response->status() === ResponseAlias::HTTP_UNAUTHORIZED) {
                throw new UnauthorizedHttpException('COMPRESSION', json_encode($exception->response->json()));
            }
        } catch (Throwable $exception) {
            \Log::error($exception);
            throw new Exception(
                $exception->getMessage(),
                is_int($exception->getCode()) ? $exception->getCode() : 0
            );
        } finally {
            if (isset($file)) {
                fclose($file);
            }

            if (file_exists($this->compileFolder)) {
                // $this->deleteDirectory($this->compileFolder);
            }
        }
    }

    public function failed(): void
    {
        $this->release(2);

        $this->throwWebhook(
            $this->originUrl,
            $this->fileName,
            $this->originId,
            false,
            $this->originTenantName
        );
    }

    private function getFileSize(): int
    {
        $filePath = realpath(str_replace('\0', '', $this->data)) ?? $this->data;

        if ($filePath === false) {
            return 0;
        }

        $fileSize = filesize($filePath);

        if ($fileSize === false) {
            return 0;
        }

        return $fileSize;
    }
}
