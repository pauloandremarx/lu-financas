<?php

namespace App\Classes;

use Psr\Container\ContainerInterface;
use Intervention\Image\ImageManager;
use App\Services\LogService;

class UploadService
{
    protected $container;
    protected $imageManager;
    private LogService $logService;
    private ?string $lastError = null;

    private array $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];
    private int $maxFileSize = 10485760; // 10 MB

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
        $this->imageManager = new ImageManager(array('driver' => 'gd'));
        $this->logService = new LogService();
        $envMax = $_ENV['UPLOAD_MAX_SIZE'] ?? null;
        if (is_numeric($envMax) && (int)$envMax > 0) {
            $this->maxFileSize = (int)$envMax;
        }
        $envMimes = $_ENV['UPLOAD_ALLOWED_MIME'] ?? null;
        if (is_string($envMimes) && trim($envMimes) !== '') {
            $this->allowedMimeTypes = $this->parseAllowedMimes($envMimes);
        }
    }

    public function upload($file)
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            $this->logFailure('upload_error', 'Falha no upload do arquivo.', ['code' => $file->getError()]);
            return false;
        }

        $uploadPath = $this->container->get('upload_directory');
        if (!is_dir($uploadPath)) {
            @mkdir($uploadPath, 0755, true);
        }

        $size = $file->getSize();
        if ($size === null || $size <= 0 || $size > $this->maxFileSize) {
            $this->logFailure('invalid_size', 'Arquivo excede o tamanho permitido.', ['size' => $size, 'max' => $this->maxFileSize]);
            return false;
        }

        $stream = $file->getStream();
        $contents = $stream->getContents();
        $stream->rewind();

        if ($contents === '' || !getimagesizefromstring($contents)) {
            $this->logFailure('invalid_image_data', 'Arquivo nao e uma imagem valida.');
            return false;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->buffer($contents);
        if (!isset($this->allowedMimeTypes[$mimeType])) {
            $this->logFailure('invalid_mime', 'Tipo de arquivo nao permitido.', ['mime' => $mimeType]);
            return false;
        }

        $filename = $this->generateFilename($mimeType);
        $fullPath = $uploadPath . DIRECTORY_SEPARATOR . $filename;

        $image = $this->imageManager->make($contents)->resize(300, null, function ($constraint) {
            $constraint->aspectRatio();
            $constraint->upsize();
        });

        $image->save($fullPath);

        return $filename;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    protected function generateFilename($mimeType)
    {
        $extension = $this->allowedMimeTypes[$mimeType] ?? 'bin';
        return sprintf('%s.%s', bin2hex(random_bytes(16)), $extension);
    }

    private function logFailure(string $reason, string $userMessage, array $context = []): void
    {
        $this->lastError = $userMessage;
        $payload = $context ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES) : '';
        $this->logService->adicionarLog('warning', "UploadService failure: {$reason}{$payload}");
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
}
