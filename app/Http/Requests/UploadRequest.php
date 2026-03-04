<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'chunk' => [
                'required',
                'file',
                'max:10486',
                'mimetypes:image/vnd.adobe.photoshop,binary/octet-stream,image/jpeg,image/png,image/gif,audio/wav,audio/mpeg,audio/m4a,' .
                    'video/webm,video/mp4,video/quicktime,video/x-msvideo,' .
                    'application/octet-stream,application/pdf,application/msword,application/vnd.ms-excel,' .
                    'application/vnd.ms-powerpoint,application/xml,' .
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document,' .
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,' .
                    'application/vnd.openxmlformats-officedocument.presentationml.presentation,' .
                    'application/zip,application/x-gzip,application/x-tar,application/x-bzip2,' .
                    'application/epub+zip,' .
                    'text/csv,text/plain,text/html'
            ],
            'fileName' => ['required', 'string'],
            'extension' => ['required', 'string'],
            'mimeType'  => ['required', 'string'],
            'chunkIndex' => ['required', 'integer'],
            'totalChunks' => ['required', 'integer'],
            'originUrl' => ['required', 'string'],
            'originId' => ['sometimes', 'integer'],
            'originUploadType' => ['sometimes', 'string'],
            'originTenantName' => ['sometimes', 'string']
        ];
    }

    public function messages(): array
    {
        return [
            'chunk.required' => 'The file is required.',
            'chunk.file' => 'Invalid file.',
            'chunk.max' => 'The file must be no larger than 50 MB.',
            'originUrl.url' => 'Invalid url',
        ];
    }
}
