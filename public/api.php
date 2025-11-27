<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once ROOT_DIR . '/src/VisitorRepository.php';
require_once ROOT_DIR . '/src/PhotoService.php';
require_once ROOT_DIR . '/src/SlideshowService.php';

$pdo = db();
$visitors = new VisitorRepository($pdo);
$photos = new PhotoService($pdo);
$slideshow = new SlideshowService($pdo);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'feed') {
        json_response(['ok' => true] + $slideshow->getActiveFeed());
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }

    if (!verify_csrf($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        json_response(['ok' => false, 'error' => 'Invalid security token. Please refresh the page.'], 403);
    }

    switch ($action) {
        case 'register':
            $name = (string) ($_POST['display_name'] ?? '');
            $consent = ($_POST['consent'] ?? '') === '1';
            $visitor = $visitors->create($name, $consent);
            $_SESSION['visitor_code'] = $visitor['visitor_code'];
            json_response([
                'ok'      => true,
                'visitor' => [
                    'code' => $visitor['visitor_code'],
                    'name' => $visitor['display_name'],
                ],
                'photos'  => [],
            ]);

        case 'returning':
            $code = (string) ($_POST['visitor_code'] ?? '');
            $consent = ($_POST['consent'] ?? '') === '1';
            $visitor = $visitors->restoreAndReconsent($code, $consent);
            $_SESSION['visitor_code'] = $visitor['visitor_code'];
            json_response([
                'ok'      => true,
                'visitor' => [
                    'code' => $visitor['visitor_code'],
                    'name' => $visitor['display_name'],
                ],
                'photos'  => $slideshow->getVisitorPhotos((int) $visitor['id']),
            ]);

        case 'upload':
            $code = (string) ($_POST['visitor_code'] ?? $_SESSION['visitor_code'] ?? '');
            $visitor = $visitors->findByCode($code);
            if (!$visitor) {
                json_response(['ok' => false, 'error' => 'Valid visitor code required before uploading.'], 400);
            }
            $results = $photos->processBatch($visitor, $_FILES['photos'] ?? []);
            json_response([
                'ok'      => true,
                'results' => $results,
                'photos'  => $slideshow->getVisitorPhotos((int) $visitor['id']),
            ]);

        case 'withdraw':
            $code = (string) ($_POST['visitor_code'] ?? '');
            $deletedCount = $visitors->withdrawConsentAndDeletePhotos($code);
            unset($_SESSION['visitor_code']);
            json_response([
                'ok'      => true,
                'deleted' => $deletedCount,
                'message' => "Consent withdrawn and {$deletedCount} photo(s) permanently removed from the slideshow.",
            ]);

        default:
            json_response(['ok' => false, 'error' => 'Unknown API action.'], 400);
    }
} catch (InvalidArgumentException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Unexpected server error occurred.'], 500);
}
