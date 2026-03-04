<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Interfaces\MediaProcessingInterface;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class BuildUploadChunks implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    private $processTries = 0;

    public function __construct(
        public string $chunk,
        public string $chunkExtension,
        public string $mimeType,
        public string $fileName,
        public int $chunkIndex,
        public int $totalChunks,
        public string $originUrl,
        public string $chunkFolder,
        public string $folderName,
        public ?int $originId = null,
        public ?string $originUploadType = null,
        public ?string $originTenantName = null,
    ) {
    }

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function handle(MediaProcessingInterface $mediaProcessor): void
    {
        $compileFolder = storage_path(
            'app/' . config('services.client.compile_folder') . '/' . $this->folderName
        );
        try {
            $receivedChunks = count(glob($this->chunkFolder . '/*'));

            if (!file_exists($compileFolder)) {
                mkdir($compileFolder, 0755, true);
            }

            if ($receivedChunks != $this->totalChunks) {
                \Log::error($this->fileName . ' has missing chunks');
            }

            $finalFilePath = "{$compileFolder}/{$this->fileName}.{$this->chunkExtension}";
            $finalFile = fopen($finalFilePath, 'ab');

            for ($i = 1; $i <= $this->totalChunks; $i++) {
                $chunkFilename = "{$this->chunkFolder}/{$i}.{$this->chunkExtension}";
                if (!file_exists($chunkFilename)) {
                    \Log::warning("Chunk file {$chunkFilename} not found");
                    continue;
                }

                $chunkFile = fopen($chunkFilename, 'rb');
                if (!$chunkFile) {
                    \Log::error("Error opening chunk file {$chunkFilename}");
                    continue;
                }

                try {
                    while (!feof($chunkFile)) {
                        fwrite($finalFile, fread($chunkFile, 10 * 1024 * 1024));
                    }
                } catch (Exception $e) {
                    \Log::error("Error occurred while handling chunk {$i}: " . $e->getMessage());
                }

                fclose($chunkFile);
            }

            fclose($finalFile);

            // $this->deleteDirectory($this->chunkFolder);

            $mediaProcessor->generateFile(
                $this->fileName,
                $this->chunkExtension,
                $this->mimeType,
                $this->originUrl,
                $finalFilePath,
                $compileFolder,
                $this->originId,
                $this->originUploadType,
                $this->originTenantName,
            );
        } catch (Throwable $e) {
            \Log::error($e);
            throw new Exception(
                $e->getMessage(),
                is_int($e->getCode()) ? $e->getCode() : 0
            );
        }
    }

    public function failed(): void
    {
        $this->processTries++;

        if ($this->processTries >= 1) {
            // $this->deleteDirectory($this->chunkFolder);

            return;
        }
        $this->release(2);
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
            // $this->deleteDirectory($folder);
        }
        rmdir($directory);
    }
}
