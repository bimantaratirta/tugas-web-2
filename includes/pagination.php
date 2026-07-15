<?php

function paginate(string $countSql, array $params, int $perPage = 10): array
{
    $stmt = db()->prepare($countSql);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
    return ['page' => $page, 'pages' => $pages, 'total' => $total,
            'limit' => $perPage, 'offset' => ($page - 1) * $perPage];
}

function render_pagination(array $p): string
{
    if ($p['pages'] <= 1) return '';
    $html = '<nav class="pagination no-print">';
    for ($i = 1; $i <= $p['pages']; $i++) {
        $qs  = http_build_query(array_merge($_GET, ['page' => $i]));
        $cls = $i === $p['page'] ? 'page-btn active' : 'page-btn';
        $html .= '<a class="' . $cls . '" href="?' . e($qs) . '">' . $i . '</a>';
    }
    return $html . '<span class="page-info">' . $p['total'] . ' data</span></nav>';
}
