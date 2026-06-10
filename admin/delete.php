<?php
require_once __DIR__ . '/_guard.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
        // supprime aussi l'image de couverture si elle est locale
        $st = db()->prepare('SELECT cover_image FROM articles WHERE id = ?');
        $st->execute([$id]);
        if ($row = $st->fetch()) {
            if (!empty($row['cover_image']) && strpos($row['cover_image'], UPLOAD_URL . '/') === 0) {
                $f = UPLOAD_DIR . '/' . basename($row['cover_image']);
                if (is_file($f)) @unlink($f);
            }
        }
        db()->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);
    }
}
header('Location: /admin/');
exit;
