<?php
function render_breadcrumbs(array $items): void
{
    echo '<nav aria-label="breadcrumb" class="mb-3"><ol class="breadcrumb vd-breadcrumb mb-0">';
    echo '<li class="breadcrumb-item"><a href="' . e(app_url('dashboard.php')) . '"><i class="bi bi-house-door"></i> Home</a></li>';
    $last = count($items) - 1;
    foreach ($items as $idx => $item) {
        if ($idx === $last || empty($item['url'])) {
            echo '<li class="breadcrumb-item active" aria-current="page">' . e($item['label']) . '</li>';
        } else {
            echo '<li class="breadcrumb-item"><a href="' . e(app_url($item['url'])) . '">' . e($item['label']) . '</a></li>';
        }
    }
    echo '</ol></nav>';
}
