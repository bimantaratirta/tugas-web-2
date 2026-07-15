<?php
$GLOBALS['__pass'] = 0;
$GLOBALS['__fail'] = 0;

function check(bool $cond, string $label): void
{
    if ($cond) { $GLOBALS['__pass']++; echo "  ok    {$label}\n"; }
    else       { $GLOBALS['__fail']++; echo "  GAGAL {$label}\n"; }
}

foreach (glob(__DIR__ . '/*.test.php') as $file) {
    echo basename($file), "\n";
    require $file;
}
echo "\nHasil: {$GLOBALS['__pass']} lulus, {$GLOBALS['__fail']} gagal\n";
exit($GLOBALS['__fail'] > 0 ? 1 : 0);
