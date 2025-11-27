<?php
declare(strict_types=1);

final class PhotoService
{
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    public function __construct(private PDO $pdo) {}

    public function maxFileSizeBytes(): int
    {
        return (int) env('MAX_FILE_SIZE_MB', '5') * 1024 * 1024;
    }

    public function maxFilesPerBatch(): int
    {
        return (int) env('MAX_FILES_PER_UPLOAD', '5');
    }

    public function processBatch(array $visitor, array $filesInput): array
    {
        if ((int) $visitor['consent_given'] !== 1) {
            throw new RuntimeException('Cannot upload photos without active display consent.');
        }

        $normalizedFiles = $this->normalizeFilesArray($filesInput);
        if (count($normalizedFiles) === 0) {
            throw new InvalidArgumentException('No files selected for upload.');
        }
        if (count($normalizedFiles) > $this->maxFilesPerBatch()) {
            throw new InvalidArgumentException('Maximum ' . $this->maxFilesPerBatch() . ' photos allowed per upload batch.');
        }

        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0755, true);
        }

        $results = [];
        foreach ($normalizedFiles as $file) {
            $results[] = $this->processSingleFile((int) $visitor['id'], $file);
        }
        return $results;
    }

    private function processSingleFile(int $visitorId, array $file): array
    {
        $origName = mb_substr(preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($file['name'] ?? 'photo')), 0, 120);

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['file' => $origName, 'ok' => false, 'error' => $this->uploadErrorMessage((int) $file['error'])];
        }

        $tmpPath = $file['tmp_name'];
        if (!is_string($tmpPath) || !is_file($tmpPath)) {
            return ['file' => $origName, 'ok' => false, 'error' => 'Temporary upload missing or incomplete.'];
        }

        $size = filesize($tmpPath);
        if ($size === false || $size <= 0) {
            return ['file' => $origName, 'ok' => false, 'error' => 'Uploaded file is empty.'];
        }
        if ($size > $this->maxFileSizeBytes()) {
            return ['file' => $origName, 'ok' => false, 'error' => 'Exceeds ' . env('MAX_FILE_SIZE_MB', '5') . ' MB size limit.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath) ?: '';
        if (!array_key_exists($mime, self::ALLOWED_MIMES)) {
            return ['file' => $origName, 'ok' => false, 'error' => 'Unsupported file type. Allowed: JPG, PNG, WEBP, GIF.'];
        }

        $imgInfo = @getimagesize($tmpPath);
        if ($imgInfo === false || $imgInfo[0] < 50 || $imgInfo[1] < 50 || $imgInfo[0] > 8000 || $imgInfo[1] > 8000) {
            return ['file' => $origName, 'ok' => false, 'error' => 'Invalid or corrupted image dimensions (must be 50x50 to 8000x8000 px).'];
        }

        $checksum = hash_file('sha256', $tmpPath);

        $dupStmt = $this->pdo->prepare(
            "SELECT id FROM photos WHERE visitor_id = :vid AND checksum_sha256 = :sum AND status = 'approved' LIMIT 1"
        );
        $dupStmt->execute([':vid' => $visitorId, ':sum' => $checksum]);
        if ($dupStmt->fetch()) {
            return ['file' => $origName, 'ok' => false, 'error' => 'Duplicate photo already in your slideshow gallery.'];
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $safeFilename = bin2hex(random_bytes(16)) . '.' . $ext;
        $tempDest = UPLOAD_DIR . '/.tmp_' . $safeFilename;
        $finalDest = UPLOAD_DIR . '/' . $safeFilename;

        if (!copy($tmpPath, $tempDest) || !rename($tempDest, $finalDest)) {
            @unlink($tempDest);
            return ['file' => $origName, 'ok' => false, 'error' => 'Failed to save image to storage.'];
        }

        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO photos (visitor_id, stored_filename, original_name_sanitized, mime_type, file_size_bytes, width, height, checksum_sha256, status)
                 VALUES (:vid, :stored, :orig, :mime, :size, :w, :h, :sum, 'approved')"
            );
            $stmt->execute([
                ':vid'    => $visitorId,
                ':stored' => $safeFilename,
                ':orig'   => $origName,
                ':mime'   => $mime,
                ':size'   => $size,
                ':w'      => (int) $imgInfo[0],
                ':h'      => (int) $imgInfo[1],
                ':sum'    => $checksum,
            ]);

            return [
                'file' => $origName,
                'ok'   => true,
                'id'   => (int) $this->pdo->lastInsertId(),
                'url'  => 'uploads/' . $safeFilename,
            ];
        } catch (Throwable $e) {
            @unlink($finalDest);
            return ['file' => $origName, 'ok' => false, 'error' => 'Database error while recording photo.'];
        }
    }

    private function normalizeFilesArray(array $files): array
    {
        if (!isset($files['name'])) {
            return [];
        }
        if (!is_array($files['name'])) {
            return [$files];
        }
        $normalized = [];
        foreach ($files['name'] as $idx => $name) {
            if (($files['error'][$idx] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $normalized[] = [
                'name'     => $name,
                'type'     => $files['type'][$idx] ?? '',
                'tmp_name' => $files['tmp_name'][$idx] ?? '',
                'error'    => $files['error'][$idx] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $files['size'][$idx] ?? 0,
            ];
        }
        return $normalized;
    }

    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds maximum upload size.',
            UPLOAD_ERR_PARTIAL => 'File upload was interrupted before completion.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            default => 'Server upload error (code ' . $code . ').',
        };
    }
}
