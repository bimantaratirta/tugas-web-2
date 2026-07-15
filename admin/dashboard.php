<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pageTitle = 'Dashboard';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/sidebar.php';
require __DIR__ . '/../partials/topbar.php';
?>
<div class="card card-pad"><p class="mb-0 text-muted">Dashboard admin — diisi pada task Dashboard.</p></div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
