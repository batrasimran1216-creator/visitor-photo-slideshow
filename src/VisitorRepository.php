<?php
declare(strict_types=1);

final class VisitorRepository
{
    public function __construct(private PDO $pdo) {}

    public function generateUniqueCode(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        for ($attempt = 0; $attempt < 15; $attempt++) {
            $bytes = random_bytes(8);
            $code = 'VST-';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[ord($bytes[$i]) % strlen($alphabet)];
            }
            if ($this->findByCode($code) === null) {
                return $code;
            }
        }
        throw new RuntimeException('Unable to generate a unique visitor code.');
    }

    public function create(string $displayName, bool $consentGiven): array
    {
        $cleanName = trim(preg_replace('/\s+/', ' ', strip_tags($displayName)));
        if (mb_strlen($cleanName) < 2 || mb_strlen($cleanName) > 80) {
            throw new InvalidArgumentException('Name must be between 2 and 80 characters.');
        }
        if (!$consentGiven) {
            throw new InvalidArgumentException('Explicit consent is required before uploading photos.');
        }

        $code = $this->generateUniqueCode();
        $stmt = $this->pdo->prepare(
            'INSERT INTO visitors (visitor_code, display_name, consent_given, consent_timestamp)
             VALUES (:code, :name, 1, CURRENT_TIMESTAMP)'
        );
        $stmt->execute([':code' => $code, ':name' => $cleanName]);

        return $this->findByCode($code);
    }

    public function findByCode(string $code): ?array
    {
        $normalized = strtoupper(trim($code));
        if (!preg_match('/^VST-[A-Z0-9]{8}$/', $normalized)) {
            return null;
        }
        $stmt = $this->pdo->prepare('SELECT * FROM visitors WHERE visitor_code = :code LIMIT 1');
        $stmt->execute([':code' => $normalized]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function restoreAndReconsent(string $code, bool $consentGiven): array
    {
        $visitor = $this->findByCode($code);
        if (!$visitor) {
            throw new InvalidArgumentException('Visitor code not found. Please check your code or register as a new visitor.');
        }
        if (!$consentGiven) {
            throw new InvalidArgumentException('Please confirm display consent to reactivate and upload photos.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE visitors
                 SET consent_given = 1, consent_timestamp = CURRENT_TIMESTAMP, consent_withdrawn_at = NULL, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );
            $stmt->execute([':id' => $visitor['id']]);

            $photoStmt = $this->pdo->prepare(
                "UPDATE photos SET status = 'approved' WHERE visitor_id = :id AND status = 'hidden'"
            );
            $photoStmt->execute([':id' => $visitor['id']]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $this->findByCode($code);
    }

    public function withdrawConsentAndDeletePhotos(string $code): int
    {
        $visitor = $this->findByCode($code);
        if (!$visitor) {
            throw new InvalidArgumentException('Invalid visitor code.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("SELECT id, stored_filename FROM photos WHERE visitor_id = :id AND status != 'deleted'");
            $stmt->execute([':id' => $visitor['id']]);
            $photos = $stmt->fetchAll();

            $delStmt = $this->pdo->prepare("UPDATE photos SET status = 'deleted' WHERE visitor_id = :id");
            $delStmt->execute([':id' => $visitor['id']]);

            $visStmt = $this->pdo->prepare(
                'UPDATE visitors SET consent_given = 0, consent_withdrawn_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
            );
            $visStmt->execute([':id' => $visitor['id']]);

            $this->pdo->commit();

            foreach ($photos as $photo) {
                $path = UPLOAD_DIR . '/' . basename($photo['stored_filename']);
                if (is_file($path)) {
                    @unlink($path);
                }
            }

            return count($photos);
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
