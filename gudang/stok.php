<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';
require_role('gudang');

$q      = trim($_GET['q'] ?? '');
$kid    = (int) ($_GET['kategori_id'] ?? 0);
$status = $_GET['status'] ?? '';
$conds = []; $params = [];
if ($q !== '')  { $conds[] = '(b.kode_barang LIKE ? OR b.nama LIKE ?)'; $params[] = "%{$q}%"; $params[] = "%{$q}%"; }
if ($kid > 0)   { $conds[] = 'b.kategori_id = ?'; $params[] = $kid; }
if ($status === 'menipis') $conds[] = 'b.stok <= b.stok_minimum AND b.stok > 0';
if ($status === 'habis')   $conds[] = 'b.stok = 0';
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$p = paginate("SELECT COUNT(*) FROM barang b {$where}", $params);
$stmt = db()->prepare("SELECT b.*, k.nama AS kategori
                       FROM barang b JOIN kategori k ON k.id = b.kategori_id
                       {$where} ORDER BY b.kode_barang
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();
$listKategori = db()->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();

$pageTitle = 'Stok Barang';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/sidebar.php';
require __DIR__ . '/../partials/topbar.php';
?>
<div class="toolbar">
  <form class="toolbar-left" method="get">
    <div class="search-box">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari kode / nama barang…">
    </div>
    <select name="kategori_id" onchange="this.form.submit()">
      <option value="0">Semua Kategori</option>
      <?php foreach ($listKategori as $k): ?>
      <option value="<?= $k['id'] ?>" <?= $kid === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" onchange="this.form.submit()">
      <option value="">Semua Status</option>
      <option value="menipis" <?= $status === 'menipis' ? 'selected' : '' ?>>Menipis</option>
      <option value="habis" <?= $status === 'habis' ? 'selected' : '' ?>>Habis</option>
    </select>
    <button class="btn btn-ghost" type="submit">Cari</button>
    <?php if ($q !== '' || $kid > 0 || $status !== ''): ?><a class="btn btn-ghost" href="stok.php">Reset</a><?php endif; ?>
  </form>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th>Kode</th><th>Barang</th><th>Satuan</th>
          <th class="num">Stok</th><th class="num">Stok Minimum</th><th>Status</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="6">
          <div class="empty"><div class="empty-title">Tidak ada data</div>Coba ubah kata kunci, kategori, atau status.</div>
        </td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="cell-main"><?= e($r['kode_barang']) ?></td>
          <td><?= e($r['nama']) ?><div class="cell-sub"><?= e($r['kategori']) ?></div></td>
          <td><?= e($r['satuan']) ?></td>
          <td class="num" style="font-weight:700;"><?= format_angka($r['stok']) ?></td>
          <td class="num"><?= format_angka($r['stok_minimum']) ?></td>
          <td><?= stok_badge((int) $r['stok'], (int) $r['stok_minimum']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?= render_pagination($p) ?>
<?php require __DIR__ . '/../partials/footer.php'; ?>
