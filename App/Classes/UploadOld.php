<?php

namespace App\Classes;

require_once __DIR__ . '/UploadService.php';

// Backward compatibility shim.
if (!class_exists(UploadService::class, false)) {
    throw new \RuntimeException('UploadService not found');
}

class_alias(UploadService::class, __NAMESPACE__ . '\\UploadOld');
