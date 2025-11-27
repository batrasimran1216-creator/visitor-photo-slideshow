<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once ROOT_DIR . '/src/SlideshowService.php';

$pdo = db();
$slideshow = new SlideshowService($pdo);
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid CSRF token.';
    } elseif (($_POST['action'] ?? '') === 'login') {
        $u = (string) ($_POST['username'] ?? '');
        $p = (string) ($_POST['password'] ?? '');
        if (hash_equals(env('ADMIN_USERNAME', 'admin'), $u) && hash_equals(env('ADMIN_PASSWORD', 'admin123'), $p)) {
            session_regenerate_id(true);
            $_SESSION['is_admin'] = true;
        } else {
            $error = 'Invalid administrator credentials.';
        }
    } elseif (!empty($_SESSION['is_admin'])) {
        $act = $_POST['action'] ?? '';
        if ($act === 'logout') {
            unset($_SESSION['is_admin']);
        } elseif ($act === 'settings') {
            $dur = max(2, min(60, (int) ($_POST['duration'] ?? 6)));
            $title = trim(strip_tags((string) ($_POST['title'] ?? 'Live Photo Wall')));
            $slideshow->updateSetting('slide_duration_seconds', (string) $dur);
            $slideshow->updateSetting('slideshow_title', $title ?: 'Live Photo Wall');
            $message = 'Slideshow settings updated.';
        } elseif ($act === 'toggle_photo') {
            $pid = (int) ($_POST['photo_id'] ?? 0);
            $newStatus = ($_POST['new_status'] ?? '') === 'approved' ? 'approved' : 'hidden';
            $stmt = $pdo->prepare('UPDATE photos SET status = :st WHERE id = :id');
            $stmt->execute([':st' => $newStatus, ':id' => $pid]);
            $message = 'Photo visibility updated.';
        } elseif ($act === 'delete_photo') {
            $pid = (int) ($_POST['photo_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT stored_filename FROM photos WHERE id = :id');
            $stmt->execute([':id' => $pid]);
            $fn = $stmt->fetchColumn();
            $pdo->prepare("UPDATE photos SET status = 'deleted' WHERE id = :id")->execute([':id' => $pid]);
            if ($fn && is_file(UPLOAD_DIR . '/' . basename((string) $fn))) {
                @unlink(UPLOAD_DIR . '/' . basename((string) $fn));
            }
            $message = 'Photo permanently deleted.';
        }
    }
}

$isAdmin = !empty($_SESSION['is_admin']);
$allPhotos = $isAdmin ? $pdo->query(
    "SELECT p.*, v.display_name, v.visitor_code, v.consent_given
     FROM photos p JOIN visitors v ON v.id = p.visitor_id
     WHERE p.status != 'deleted' ORDER BY p.id DESC"
)->fetchAll() : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Moderation — Visitor Photo Slideshow</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <h1>Slideshow Admin</h1>
        <nav>
            <a href="index.php" class="btn btn-outline">Visitor Portal</a>
            <a href="slideshow.php" target="_blank" class="btn btn-outline">Live TV ↗</a>
            <?php if ($isAdmin): ?>
            <form method="post" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="btn btn-ghost">Logout</button>
            </form>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container">
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>

    <?php if (!$isAdmin): ?>
        <section class="card" style="max-width:420px;margin:2rem auto;">
            <h2>Administrator Login</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="login">
                <label>Username <input type="text" name="username" required></label>
                <label>Password <input type="password" name="password" required></label>
                <button type="submit" class="btn btn-primary">Sign In</button>
            </form>
        </section>
    <?php else: ?>
        <section class="card">
            <h2>Display Settings</h2>
            <form method="post" class="inline-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="settings">
                <label>Slideshow Title
                    <input type="text" name="title" value="<?= e($slideshow->getSetting('slideshow_title', 'Welcome Visitors — Live Photo Wall')) ?>" required>
                </label>
                <label>Duration per Slide (seconds)
                    <input type="number" name="duration" min="2" max="60" value="<?= (int) $slideshow->getSetting('slide_duration_seconds', '6') ?>" required>
                </label>
                <button type="submit" class="btn btn-primary">Save Settings</button>
            </form>
        </section>

        <section class="card">
            <h2>Uploaded Photos Moderation (<?= count($allPhotos) ?>)</h2>
            <div class="thumb-grid">
                <?php foreach ($allPhotos as $p): ?>
                <div class="thumb-card">
                    <img src="uploads/<?= e(basename($p['stored_filename'])) ?>" alt="Visitor photo">
                    <div class="thumb-meta">
                        <strong><?= e($p['display_name']) ?></strong> (<code><?= e($p['visitor_code']) ?></code>)<br>
                        <small>Status: <strong><?= e($p['status']) ?></strong> • Consent: <?= $p['consent_given'] ? 'Yes' : 'Withdrawn' ?></small>
                        <div class="btn-row">
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="toggle_photo">
                                <input type="hidden" name="photo_id" value="<?= (int) $p['id'] ?>">
                                <input type="hidden" name="new_status" value="<?= $p['status'] === 'approved' ? 'hidden' : 'approved' ?>">
                                <button type="submit" class="btn btn-outline btn-sm"><?= $p['status'] === 'approved' ? 'Hide' : 'Approve' ?></button>
                            </form>
                            <form method="post" onsubmit="return confirm('Permanently delete this photo?');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_photo">
                                <input type="hidden" name="photo_id" value="<?= (int) $p['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
