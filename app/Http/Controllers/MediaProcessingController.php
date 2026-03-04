<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UploadRequest;
use App\Services\MediaProcessingService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Exceptions\HttpResponseException;

class MediaProcessingController extends Controller
{
    public function __construct(
        private readonly MediaProcessingService $mediaProcessingService,
    ) {
    }

    public function processChunks(UploadRequest $request): JsonResponse|Response
    {
        $data = $request->validated();

        try {
            $this->mediaProcessingService->processChunks($data);

            return response()->noContent();
        } catch (Exception $e) {
            \Log::error($e);
            throw new HttpResponseException(
                response()->json(['message' => 'Upload Error'], 500)
            );
        }
    }
}
