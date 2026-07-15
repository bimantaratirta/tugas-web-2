<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/pagination.php';
require_role('admin');

$q   = trim($_GET['q'] ?? '');
$kid = (int) ($_GET['kategori_id'] ?? 0);
$conds = []; $params = [];
if ($q !== '')  { $conds[] = '(b.kode_barang LIKE ? OR b.nama LIKE ?)'; $params[] = "%{$q}%"; $params[] = "%{$q}%"; }
if ($kid > 0)   { $conds[] = 'b.kategori_id = ?'; $params[] = $kid; }
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$p = paginate("SELECT COUNT(*) FROM barang b {$where}", $params);
$stmt = db()->prepare("SELECT b.*, k.nama AS kategori
                       FROM barang b JOIN kategori k ON k.id = b.kategori_id
                       {$where} ORDER BY b.kode_barang
                       LIMIT {$p['limit']} OFFSET {$p['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();
$listKategori = db()->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();

$pageTitle = 'Barang';
require __DIR__ . '/../../partials/head.php';
require __DIR__ . '/../../partials/sidebar.php';
require __DIR__ . '/../../partials/topbar.php';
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
    <button class="btn btn-ghost" type="submit">Cari</button>
    <?php if ($q !== '' || $kid > 0): ?><a class="btn btn-ghost" href="index.php">Reset</a><?php endif; ?>
  </form>
  <a class="btn btn-primary" href="form.php">+ Tambah Barang</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th>Kode</th><th>Barang</th><th>Satuan</th>
          <th class="num">Harga</th><th class="num">Stok</th><th>Status</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="7">
          <div class="empty"><div class="empty-title">Tidak ada data</div>Coba ubah kata kunci atau kategori.</div>
        </td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="cell-main"><?= e($r['kode_barang']) ?></td>
          <td><?= e($r['nama']) ?><div class="cell-sub"><?= e($r['kategori']) ?></div></td>
          <td><?= e($r['satuan']) ?></td>
          <td class="num"><?= format_rupiah($r['harga']) ?></td>
          <td class="num" style="font-weight:700;"><?= format_angka($r['stok']) ?></td>
          <td><?= stok_badge((int) $r['stok'], (int) $r['stok_minimum']) ?></td>
          <td class="row-actions">
            <a class="btn btn-ghost btn-sm" href="form.php?id=<?= $r['id'] ?>">Ubah</a>
            <form method="post" action="delete.php"
                  data-confirm="Hapus barang '<?= e($r['nama']) ?>'? Tindakan ini tidak bisa dibatalkan.">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $r['id'] ?>">
              <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?= render_pagination($p) ?>
<?php require __DIR__ . '/../../partials/footer.php'; ?>
