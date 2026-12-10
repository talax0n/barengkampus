<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class Document extends Model
{
    protected $primaryKey = 'path';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['path', 'mime', 'contents'];

    public static function put(string $path, string $mime, string $bytes): string
    {
        static::updateOrCreate(['path' => $path], ['mime' => $mime, 'contents' => base64_encode($bytes)]);

        return $path;
    }

    public static function storeUpload(UploadedFile $file): string
    {
        return static::put('documents/'.Str::uuid().'.'.$file->extension(), $file->getMimeType(), $file->get());
    }

    public function toResponse(): Response
    {
        return response(base64_decode($this->contents), 200, [
            'Content-Type' => $this->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }
}
