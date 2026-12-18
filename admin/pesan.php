<?php
$adminTitle = 'Pesan Kontak';
$adminNav = 'pesan';
require_once __DIR__ . '/_layout_start.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $msgId = (int)($_POST['msg_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_read') {
        $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$msgId]);
        setFlash('success', 'Pesan ditandai sudah dibaca.');
    } elseif ($action === 'delete_msg') {
        $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$msgId]);
        setFlash('info', 'Pesan telah dihapus.');
    }
    redirect('admin/pesan.php');
}

$messages = $pdo->query('SELECT * FROM contact_messages ORDER BY is_read ASC, created_at DESC')->fetchAll();
?>

<div style="margin-bottom:22px;">
  <span class="section-eyebrow">Kotak Masuk</span>
  <h1 style="margin:0;font-size:1.9rem;">Pesan dari Pelanggan</h1>
</div>

<div style="display:grid;gap:14px;">
  <?php if (!$messages): ?>
    <div class="glass-card" style="padding:36px;text-align:center;">
      <p class="text-muted" style="margin:0;">Belum ada pesan masuk.</p>
    </div>
  <?php else: ?>
    <?php foreach ($messages as $m): ?>
      <div class="glass-card" style="padding:20px;">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:10px;">
          <div>
            <strong><?= e($m['subject']) ?></strong>
            <?php if (!$m['is_read']): ?>
              <span class="badge badge-info" style="margin-left:8px;">Baru</span>
            <?php endif; ?>
            <div class="text-muted" style="font-size:0.85rem;margin-top:2px;">
              Dari: <?= e($m['name']) ?> (<?= e($m['email']) ?><?= $m['phone'] ? ' &bull; ' . e($m['phone']) : '' ?>) &bull; <?= e(formatTanggal($m['created_at'])) ?>
            </div>
          </div>
          <div style="display:flex;gap:8px;">
            <?php if (!$m['is_read']): ?>
              <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="mark_read">
                <input type="hidden" name="msg_id" value="<?= (int)$m['id'] ?>">
                <button type="submit" class="btn btn-glass btn-sm">Tandai Dibaca</button>
              </form>
            <?php endif; ?>
            <form method="post" onsubmit="return confirm('Hapus pesan ini?');">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="delete_msg">
              <input type="hidden" name="msg_id" value="<?= (int)$m['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
            </form>
          </div>
        </div>
        <p style="margin:0;color:var(--text-muted);"><?= nl2br(e($m['message'])) ?></p>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/_layout_end.php'; ?>
