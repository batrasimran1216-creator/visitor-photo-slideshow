<?php
declare(strict_types=1);

$relTestDb = 'database/test_' . bin2hex(random_bytes(4)) . '.sqlite';
putenv("DB_PATH={$relTestDb}");
$testDb = dirname(__DIR__) . '/' . $relTestDb;

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once ROOT_DIR . '/src/VisitorRepository.php';
require_once ROOT_DIR . '/src/PhotoService.php';
require_once ROOT_DIR . '/src/SlideshowService.php';

$pdo = db();
$visitors = new VisitorRepository($pdo);
$photos = new PhotoService($pdo);
$slideshow = new SlideshowService($pdo);

$passed = 0;
function assert_true(bool $cond, string $label): void {
    global $passed;
    if (!$cond) {
        fwrite(STDERR, "[FAIL] {$label}\n");
        exit(1);
    }
    $passed++;
    echo "[PASS] {$label}\n";
}

function make_temp_png(int $seed = 1): string {
    $tmp = tempnam(sys_get_temp_dir(), 'img');
    $im = imagecreatetruecolor(120, 120);
    $color = imagecolorallocate($im, ($seed * 40) % 255, 120, 200);
    imagefilledrectangle($im, 0, 0, 120, 120, $color);
    imagepng($im, $tmp);
    imagedestroy($im);
    return $tmp;
}

try {
    $feed = $slideshow->getActiveFeed();
    assert_true(count($feed['slides']) === 0, 'Empty slideshow returns 0 slides safely');

    $blocked = false;
    try {
        $visitors->create('Alice', false);
    } catch (InvalidArgumentException) {
        $blocked = true;
    }
    assert_true($blocked, 'Registration rejected without explicit consent');

    $v1 = $visitors->create('Aarav Patel', true);
    assert_true((bool) preg_match('/^VST-[A-Z0-9]{8}$/', $v1['visitor_code']), 'Visitor code generated in VST-XXXXXXXX format');

    $png1 = make_temp_png(1);
    $png2 = make_temp_png(2);
    $res = $photos->processBatch($v1, [
        'name'     => ['photo1.png', 'photo2.png'],
        'tmp_name' => [$png1, $png2],
        'error'    => [UPLOAD_ERR_OK, UPLOAD_ERR_OK],
        'size'     => [filesize($png1), filesize($png2)],
    ]);
    assert_true($res[0]['ok'] === true && $res[1]['ok'] === true, 'Multiple valid photos uploaded and approved');

    $dup = $photos->processBatch($v1, [
        'name'     => ['photo1_copy.png'],
        'tmp_name' => [$png1],
        'error'    => [UPLOAD_ERR_OK],
        'size'     => [filesize($png1)],
    ]);
    assert_true($dup[0]['ok'] === false, 'Duplicate photo checksum rejected');

    $fakeTxt = tempnam(sys_get_temp_dir(), 'txt');
    file_put_contents($fakeTxt, "<?php echo 'hack'; ?>");
    $bad = $photos->processBatch($v1, [
        'name'     => ['shell.jpg'],
        'tmp_name' => [$fakeTxt],
        'error'    => [UPLOAD_ERR_OK],
        'size'     => [filesize($fakeTxt)],
    ]);
    assert_true($bad[0]['ok'] === false, 'Disguised PHP file with .jpg extension rejected by finfo/getimagesize');

    $feed = $slideshow->getActiveFeed();
    assert_true(count($feed['slides']) === 2, 'Live slideshow immediately contains 2 approved photos');

    $deleted = $visitors->withdrawConsentAndDeletePhotos($v1['visitor_code']);
    assert_true($deleted === 2, 'Consent withdrawal deleted 2 visitor photos');
    assert_true(count($slideshow->getActiveFeed()['slides']) === 0, 'Withdrawn photos immediately removed from live slideshow');

    $vReturned = $visitors->restoreAndReconsent($v1['visitor_code'], true);
    assert_true((int) $vReturned['consent_given'] === 1, 'Returning visitor recognized and consent restored');

    echo "\nAll {$passed} automated tests passed successfully!\n";
} finally {
    foreach ([$png1 ?? null, $png2 ?? null, $fakeTxt ?? null, $testDb, $testDb . '-wal', $testDb . '-shm'] as $f) {
        if ($f && is_file($f)) @unlink($f);
    }
}
