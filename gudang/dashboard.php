<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('gudang');
$pageTitle = 'Dashboard';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/sidebar.php';
require __DIR__ . '/../partials/topbar.php';
?>
<div class="card card-pad"><p class="mb-0 text-muted">Dashboard gudang — diisi pada task Dashboard.</p></div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
