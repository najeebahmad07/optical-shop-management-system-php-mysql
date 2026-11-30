<?php
/**
 * Flash Alerts Helper
 */

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message,
    ];
}

function render_flashes(): string
{
    if (empty($_SESSION['flash_messages'])) {
        return '';
    }
    $messages = $_SESSION['flash_messages'];
    unset($_SESSION['flash_messages']);

    $icons = [
        'success' => 'bi-check-circle-fill',
        'danger' => 'bi-exclamation-triangle-fill',
        'warning' => 'bi-exclamation-circle-fill',
        'info' => 'bi-info-circle-fill',
    ];

    $html = '';
    foreach ($messages as $m) {
        $type = in_array($m['type'], ['success', 'danger', 'warning', 'info'], true) ? $m['type'] : 'info';
        $icon = $icons[$type];
        $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm" role="alert">';
        $html .= '<i class="bi ' . $icon . '"></i>';
        $html .= '<div>' . e($m['message']) . '</div>';
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        $html .= '</div>';
    }
    return $html;
}
