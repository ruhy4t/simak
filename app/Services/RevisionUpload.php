<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

final class RevisionUpload extends UploadedFile
{
    public function __construct(
        string $localPath,
        public readonly string $sourcePath,
        string $mime,
        public readonly ?string $versionId,
    ) {
        parent::__construct($localPath, basename($sourcePath), $mime, null, true);
    }
}
