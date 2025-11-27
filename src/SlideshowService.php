<?php
declare(strict_types=1);

final class SlideshowService
{
    public function __construct(private PDO $pdo) {}

    public function getActiveFeed(): array
    {
        $stmt = $this->pdo->query(
            "SELECT p.id, p.stored_filename, p.uploaded_at, v.display_name, v.visitor_code
             FROM photos p
             INNER JOIN visitors v ON v.id = p.visitor_id
             WHERE p.status = 'approved' AND v.consent_given = 1
             ORDER BY p.id ASC"
        );

        $slides = [];
        foreach ($stmt->fetchAll() as $row) {
            $diskPath = UPLOAD_DIR . '/' . basename($row['stored_filename']);
            if (!is_file($diskPath)) {
                continue;
            }
            $slides[] = [
                'id'           => (int) $row['id'],
                'url'          => 'uploads/' . basename($row['stored_filename']),
                'visitor_name' => $row['display_name'],
                'uploaded_at'  => $row['uploaded_at'],
            ];
        }

        return [
            'title'            => $this->getSetting('slideshow_title', 'Welcome Visitors — Live Photo Wall'),
            'duration_seconds' => max(2, min(60, (int) $this->getSetting('slide_duration_seconds', env('SLIDE_DURATION_SECONDS', '6')))),
            'poll_interval_ms' => max(1500, (int) env('POLL_INTERVAL_MS', '3000')),
            'slides'           => $slides,
        ];
    }

    public function getVisitorPhotos(int $visitorId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, stored_filename, original_name_sanitized, status, uploaded_at
             FROM photos WHERE visitor_id = :vid AND status != 'deleted' ORDER BY id DESC"
        );
        $stmt->execute([':vid' => $visitorId]);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = [
                'id'     => (int) $row['id'],
                'url'    => 'uploads/' . basename($row['stored_filename']),
                'name'   => $row['original_name_sanitized'],
                'status' => $row['status'],
                'date'   => $row['uploaded_at'],
            ];
        }
        return $items;
    }

    public function getSetting(string $key, string $default = ''): string
    {
        $stmt = $this->pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = :k LIMIT 1');
        $stmt->execute([':k' => $key]);
        $val = $stmt->fetchColumn();
        return ($val !== false) ? (string) $val : $default;
    }

    public function updateSetting(string $key, string $value): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value, updated_at)
             VALUES (:k, :v, CURRENT_TIMESTAMP)
             ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([':k' => $key, ':v' => $value]);
    }
}
