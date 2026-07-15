<div class="print-only print-header">
  <div>
    <h2>ERP Gudang — PT Contoh Sejahtera</h2>
    <div><?= e($printTitle) ?></div>
  </div>
  <div class="meta">
    Dicetak: <?= date('d/m/Y H:i') ?><br>
    Oleh: <?= e(current_user()['nama']) ?> (<?= current_user()['role'] === 'admin' ? 'Administrator' : 'Pengelola Gudang' ?>)
  </div>
</div>
