<?php
/**
 * VisionDesk Core Helper Functions
 */

require_once __DIR__ . '/../config/database.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_url(string $path = ''): string
{
    $base = rtrim(app_config()['app_url'] ?? '', '/');
    $path = ltrim($path, '/');
    if ($path !== '') {
        // Strip .php extension for clean user-friendly slugs while preserving query string
        if (str_contains($path, '?')) {
            [$p, $q] = explode('?', $path, 2);
            $p = preg_replace('/\.php$/', '', $p);
            $path = $p . '?' . $q;
        } else {
            $path = preg_replace('/\.php$/', '', $path);
        }
        return $base . '/' . $path;
    }
    return $base;
}

function redirect(string $path): never
{
    $url = str_starts_with($path, 'http') ? $path : app_url($path);
    header('Location: ' . $url);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)$token)) {
        http_response_code(403);
        exit('Invalid or expired security token (CSRF). Please refresh and try again.');
    }
}

function get_setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $stmt = db()->query('SELECT setting_key, setting_value FROM settings');
            foreach ($stmt->fetchAll() as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            return $default;
        }
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}

function set_setting(string $key, ?string $value): void
{
    $stmt = db()->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
}

function format_money(float|int|string|null $amount, bool $withSymbol = true): string
{
    $num = (float)($amount ?? 0);
    $formatted = number_format($num, 2, '.', ',');
    if (!$withSymbol) {
        return $formatted;
    }
    $symbol = get_setting('currency_symbol', '₹') ?? '₹';
    return $symbol . ' ' . $formatted;
}

function format_date(?string $date, ?string $format = null): string
{
    if (empty($date) || $date === '0000-00-00') {
        return '—';
    }
    $fmt = $format ?? (get_setting('date_format', 'd-m-Y') ?: 'd-m-Y');
    try {
        return (new DateTime($date))->format($fmt);
    } catch (Throwable $e) {
        return $date;
    }
}

function format_datetime(?string $dt): string
{
    if (empty($dt)) {
        return '—';
    }
    $fmt = (get_setting('date_format', 'd-m-Y') ?: 'd-m-Y') . ' H:i';
    try {
        return (new DateTime($dt))->format($fmt);
    } catch (Throwable $e) {
        return $dt;
    }
}

/**
 * Format phone number and build official WhatsApp wa.me link.
 * - Strips spaces, brackets, dashes, plus signs.
 * - Removes leading 0 or international 00 prefix.
 * - Uses configured country calling code unless already present.
 * - Validates length (8 to 15 digits).
 */
function format_whatsapp_number(?string $phone): ?string
{
    $raw = trim((string)$phone);
    if ($raw === '') {
        return null;
    }

    $hasPlus = str_starts_with($raw, '+');
    $digits = preg_replace('/\D+/', '', $raw);
    if ($digits === '' || $digits === null) {
        return null;
    }

    if (str_starts_with($digits, '00')) {
        $digits = substr($digits, 2);
        $hasPlus = true;
    }

    $countryCode = preg_replace('/\D+/', '', (string)get_setting('whatsapp_country_code', '91'));
    if ($countryCode === '') {
        $countryCode = '91';
    }

    if (!$hasPlus) {
        $digits = ltrim($digits, '0');
        // If local 10-digit number (or shorter than 11 digits) and doesn't already start with countryCode + 10 digits
        if (!str_starts_with($digits, $countryCode) || strlen($digits) <= 10) {
            $digits = $countryCode . $digits;
        }
    }

    if (strlen($digits) < 8 || strlen($digits) > 15) {
        return null;
    }

    return $digits;
}

function build_whatsapp_url(?string $phone, string $message = ''): ?string
{
    $number = format_whatsapp_number($phone);
    if ($number === null) {
        return null;
    }
    $url = 'https://wa.me/' . $number;
    if (trim($message) !== '') {
        $url .= '?text=' . rawurlencode($message);
    }
    return $url;
}

function render_whatsapp_link(?string $phone, string $message = '', string $label = ''): string
{
    $url = build_whatsapp_url($phone, $message);
    if ($url === null) {
        return '';
    }
    $title = $label !== '' ? $label : 'Chat on WhatsApp';
    return '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer" class="btn-whatsapp-icon" title="' . e($title) . '">'
        . '<i class="bi bi-whatsapp"></i>'
        . ($label !== '' ? ' <span>' . e($label) . '</span>' : '')
        . '</a>';
}

function get_whatsapp_template(string $key, array $vars = []): string
{
    try {
        $stmt = db()->prepare("SELECT message_body FROM whatsapp_templates WHERE template_key = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$key]);
        $body = $stmt->fetchColumn();
        if (!$body) {
            return '';
        }
        foreach ($vars as $k => $v) {
            $body = str_replace('{' . $k . '}', (string)$v, $body);
        }
        return $body;
    } catch (Throwable $e) {
        return '';
    }
}

function generate_sequence_number(string $table, string $column, string $prefix): string
{
    $ym = date('ym');
    $like = $prefix . $ym . '-%';
    $stmt = db()->prepare("SELECT {$column} FROM {$table} WHERE {$column} LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$like]);
    $last = $stmt->fetchColumn();
    $next = 1;
    if ($last && preg_match('/-(\d+)$/', (string)$last, $m)) {
        $next = (int)$m[1] + 1;
    }
    return $prefix . $ym . '-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
}

/**
 * Consistent Order Financial Calculation from Ledger
 * Total Paid = Sum of all completed non-reversed payments (excluding reversals, or net sum)
 * Outstanding Balance = Order Total - Total Paid - Adjustment
 */
function get_order_financials(int $orderId): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, total_amount, adjustment_amount FROM orders WHERE id = ?');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order) {
        return [
            'order_total' => 0.0,
            'total_paid' => 0.0,
            'first_advance' => 0.0,
            'secondary_advance' => 0.0,
            'additional_advance' => 0.0,
            'balance_paid' => 0.0,
            'adjustment' => 0.0,
            'balance' => 0.0,
        ];
    }

    $payStmt = $pdo->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END), 0) AS total_paid,
            COALESCE(SUM(CASE WHEN status = 'completed' AND payment_stage = 'first_advance' THEN amount ELSE 0 END), 0) AS first_advance,
            COALESCE(SUM(CASE WHEN status = 'completed' AND payment_stage = 'secondary_advance' THEN amount ELSE 0 END), 0) AS secondary_advance,
            COALESCE(SUM(CASE WHEN status = 'completed' AND payment_stage = 'additional_advance' THEN amount ELSE 0 END), 0) AS additional_advance,
            COALESCE(SUM(CASE WHEN status = 'completed' AND payment_stage = 'balance_payment' THEN amount ELSE 0 END), 0) AS balance_paid
         FROM payments
         WHERE order_id = ?"
    );
    $payStmt->execute([$orderId]);
    $p = $payStmt->fetch();

    $orderTotal = (float)$order['total_amount'];
    $adjustment = (float)$order['adjustment_amount'];
    $totalPaid = (float)$p['total_paid'];
    $balance = round($orderTotal - $totalPaid - $adjustment, 2);

    return [
        'order_total' => $orderTotal,
        'total_paid' => $totalPaid,
        'first_advance' => (float)$p['first_advance'],
        'secondary_advance' => (float)$p['secondary_advance'],
        'additional_advance' => (float)$p['additional_advance'],
        'balance_paid' => (float)$p['balance_paid'],
        'adjustment' => $adjustment,
        'balance' => $balance,
    ];
}

function log_activity(
    string $module,
    string $action,
    string $description,
    ?string $entityType = null,
    ?int $entityId = null,
    ?array $oldValues = null,
    ?array $newValues = null
): void {
    try {
        $user = function_exists('current_user') ? current_user() : null;
        $stmt = db()->prepare(
            'INSERT INTO activity_logs (user_id, branch_id, module, action, entity_type, entity_id, description, old_values, new_values, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $user['id'] ?? null,
            $user['branch_id'] ?? null,
            $module,
            $action,
            $entityType,
            $entityId,
            $description,
            $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
            $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        error_log('Activity log failed: ' . $e->getMessage());
    }
}

function paginate(int $totalRows, int $perPage = 20, int $currentPage = 1): array
{
    $perPage = max(1, $perPage);
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;
    return [
        'total_rows' => $totalRows,
        'per_page' => $perPage,
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'offset' => $offset,
    ];
}

function render_pagination(array $pg, array $queryParams = []): string
{
    if ($pg['total_pages'] <= 1) {
        return '';
    }
    unset($queryParams['page']);
    $baseQuery = http_build_query($queryParams);
    $prefix = $baseQuery !== '' ? '?' . $baseQuery . '&page=' : '?page=';

    $html = '<nav aria-label="Page navigation"><ul class="pagination pagination-sm mb-0">';
    $prevDisabled = $pg['current_page'] <= 1 ? ' disabled' : '';
    $html .= '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . e($prefix . max(1, $pg['current_page'] - 1)) . '">&laquo;</a></li>';

    $start = max(1, $pg['current_page'] - 2);
    $end = min($pg['total_pages'], $pg['current_page'] + 2);
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $pg['current_page'] ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e($prefix . $i) . '">' . $i . '</a></li>';
    }

    $nextDisabled = $pg['current_page'] >= $pg['total_pages'] ? ' disabled' : '';
    $html .= '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . e($prefix . min($pg['total_pages'], $pg['current_page'] + 1)) . '">&raquo;</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

function order_status_badge(string $status): string
{
    $map = [
        'new' => ['New', 'bg-primary-subtle text-primary'],
        'confirmed' => ['Confirmed', 'bg-info-subtle text-info'],
        'processing' => ['Processing', 'bg-warning-subtle text-warning'],
        'ready_for_delivery' => ['Ready for Delivery', 'bg-info-subtle text-info'],
        'partially_delivered' => ['Partially Delivered', 'bg-warning-subtle text-warning'],
        'delivered' => ['Delivered', 'bg-success-subtle text-success'],
        'cancelled' => ['Cancelled', 'bg-danger-subtle text-danger'],
    ];
    [$label, $cls] = $map[$status] ?? [ucwords(str_replace('_', ' ', $status)), 'bg-secondary-subtle text-secondary'];
    return '<span class="badge rounded-pill ' . $cls . '">' . e($label) . '</span>';
}

function delivery_status_badge(string $status): string
{
    $map = [
        'pending' => ['Pending', 'bg-warning-subtle text-warning'],
        'ready' => ['Ready', 'bg-info-subtle text-info'],
        'partially_delivered' => ['Partial', 'bg-warning-subtle text-warning'],
        'delivered' => ['Delivered', 'bg-success-subtle text-success'],
        'cancelled' => ['Cancelled', 'bg-danger-subtle text-danger'],
    ];
    [$label, $cls] = $map[$status] ?? [ucwords(str_replace('_', ' ', $status)), 'bg-secondary-subtle text-secondary'];
    return '<span class="badge rounded-pill ' . $cls . '">' . e($label) . '</span>';
}

function handle_secure_upload(array $file, string $subDir, array $allowedMimes, int $maxBytes = 2097152): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed.'];
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'error' => 'File exceeds maximum allowed size (' . round($maxBytes / 1048576, 1) . ' MB).'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!array_key_exists($mime, $allowedMimes)) {
        return ['ok' => false, 'error' => 'Invalid file type: ' . $mime];
    }

    $ext = $allowedMimes[$mime];
    $dir = VISIONDESK_ROOT . '/storage/uploads/' . trim($subDir, '/');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $filename = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Unable to save uploaded file.'];
    }

    return ['ok' => true, 'path' => 'storage/uploads/' . trim($subDir, '/') . '/' . $filename];
}
