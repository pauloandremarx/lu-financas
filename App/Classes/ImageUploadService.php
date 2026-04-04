<?php

namespace App\Classes;

use Intervention\Image\ImageManager;
use App\Services\LogService;

class ImageUploadService
{
    private $intervention;
    private $image;
    private $type;
    private $resized = false;
    private $resizeWidth;
    private $resizeHeight;
    private $uploadedFileName;
    private LogService $logService;
    private ?string $lastError = null;
    private array $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];
    private int $maxFileSize = 10485760; // 10 MB

    public function __construct($imageName = null)
    {
        $this->intervention = new ImageManager;
        $this->logService = new LogService();
        $envMax = $_ENV['UPLOAD_MAX_SIZE'] ?? null;
        if (is_numeric($envMax) && (int)$envMax > 0) {
            $this->maxFileSize = (int)$envMax;
        }
        $envMimes = $_ENV['UPLOAD_ALLOWED_MIME'] ?? null;
        if (is_string($envMimes) && trim($envMimes) !== '') {
            $this->allowedMimeTypes = $this->parseAllowedMimes($envMimes);
        }
        if ($imageName !== null && isset($_FILES[$imageName])) {
            $this->image = $_FILES[$imageName];
        } else {
            $this->image = null;
        }
    }

    private function generateUniqueName()
    {
        $extension = $this->detectExtension();
        return bin2hex(random_bytes(16)) . ".$extension";
    }

    public function size($type)
    {
        [$this->resizeWidth, $this->resizeHeight] = $this->determineSizeByType($type);
        $this->resized = true;
        return $this;
    }

    private function determineSizeByType($type)
    {
        switch ($type) {
            case 'banner':
                $width = 1920;
                $height = null;
                break;
            case 'thumbnail':
                $width = 300;
                $height = 300;
                break;
            case 'post':
            default:
                $width = 1500;
                $height = null;
                break;
        }
        return [$width, $height];
    }

    public function upload()
    {

        if (!$this->resized) {
            $this->logFailure('resize_not_set', 'Defina o tamanho antes do upload.');
            return false;
        }

        if (!$this->image || !isset($this->image['tmp_name'])) {
            $this->logFailure('missing_image_data', 'Arquivo de imagem nao encontrado.');
            return false;
        }

        if (!isset($this->image['size']) || $this->image['size'] <= 0 || $this->image['size'] > $this->maxFileSize) {
            $this->logFailure('invalid_size', 'Arquivo excede o tamanho permitido.', ['size' => $this->image['size'] ?? null, 'max' => $this->maxFileSize]);
            return false;
        }

        if (!is_uploaded_file($this->image['tmp_name'])) {
            $this->logFailure('not_uploaded_file', 'Upload invalido.');
            return false;
        }

        $mimeType = $this->detectMimeType($this->image['tmp_name']);
        if (!$mimeType || !isset($this->allowedMimeTypes[$mimeType])) {
            $this->logFailure('invalid_mime', 'Tipo de arquivo nao permitido.', ['mime' => $mimeType]);
            return false;
        }

        if (!getimagesize($this->image['tmp_name'])) {
            $this->logFailure('invalid_image_data', 'Arquivo nao e uma imagem valida.');
            return false;
        }

        $this->uploadedFileName = $this->generateUniqueName();
        $uploadDir = self::basePath() . '/public/uploads/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }
        $filePath = $uploadDir . $this->uploadedFileName;
        $image = $this->intervention->make($this->image['tmp_name']);

        if ($this->resizeWidth && $this->resizeHeight) {
            $image->fit($this->resizeWidth, $this->resizeHeight, function ($constraint) {
                $constraint->upsize();
            });
        } else {
            $image->resize($this->resizeWidth, null, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });
        }

        $image->save($filePath);
        return $this->uploadedFileName;
    }

    public function getName()
    {
        return $this->uploadedFileName;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function deleteByName($fileName)
    {
        if (!$fileName) {
            return false;
        }

        $safeName = basename($fileName);
        $filePath = self::basePath() . '/public/uploads/' . $safeName;
        if (file_exists($filePath)) {
            unlink($filePath);
            return true;
        }
        return false;
    }

    private function detectMimeType($tmpPath): ?string
    {
        if (!is_file($tmpPath)) {
            return null;
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        return $finfo->file($tmpPath) ?: null;
    }

    private function detectExtension(): string
    {
        if (!$this->image || !isset($this->image['tmp_name'])) {
            return 'bin';
        }
        $mimeType = $this->detectMimeType($this->image['tmp_name']);
        return $this->allowedMimeTypes[$mimeType] ?? 'bin';
    }

    private function logFailure(string $reason, string $userMessage, array $context = []): void
    {
        $this->lastError = $userMessage;
        $payload = $context ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES) : '';
        $this->logService->adicionarLog('warning', "Image upload failure: {$reason}{$payload}");
    }

    private function parseAllowedMimes(string $envMimes): array
    {
        $map = [];
        $items = array_filter(array_map('trim', explode(',', $envMimes)));
        foreach ($items as $mime) {
            if (!preg_match('/^[a-z0-9\\-\\.]+\\/[a-z0-9\\-\\.]+$/i', $mime)) {
                continue;
            }
            $ext = strtolower(substr(strrchr($mime, '/'), 1)) ?: 'bin';
            $map[$mime] = $ext;
        }
        return !empty($map) ? $map : $this->allowedMimeTypes;
    }

    private static function basePath(): string
    {
        $vendorDir = dirname(dirname(__FILE__));
        return dirname($vendorDir);
    }
}
