<?php
/**
 * VisionDesk Role-Based Access Control (RBAC)
 */

require_once __DIR__ . '/auth.php';

function user_permissions_map(int $userId, int $roleId): array
{
    static $cache = [];
    if (isset($cache[$userId])) {
        return $cache[$userId];
    }

    $pdo = db();
    // Role permissions
    $stmt = $pdo->prepare(
        'SELECT p.code FROM permissions p
         INNER JOIN role_permissions rp ON rp.permission_id = p.id
         WHERE rp.role_id = ?'
    );
    $stmt->execute([$roleId]);
    $perms = [];
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $code) {
        $perms[$code] = true;
    }

    // Per-user overrides
    $uStmt = $pdo->prepare(
        'SELECT p.code, up.allowed FROM user_permissions up
         INNER JOIN permissions p ON p.id = up.permission_id
         WHERE up.user_id = ?'
    );
    $uStmt->execute([$userId]);
    foreach ($uStmt->fetchAll() as $row) {
        if ((int)$row['allowed'] === 1) {
            $perms[$row['code']] = true;
        } else {
            unset($perms[$row['code']]);
        }
    }

    $cache[$userId] = $perms;
    return $perms;
}

function has_permission(string $permissionCode): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    if ($user['role_slug'] === 'super_admin') {
        return true;
    }
    $perms = user_permissions_map((int)$user['id'], (int)$user['role_id']);
    return isset($perms[$permissionCode]);
}

function require_permission(string $permissionCode): void
{
    require_login();
    if (!has_permission($permissionCode)) {
        http_response_code(403);
        include __DIR__ . '/403.php';
        exit;
    }
}

/**
 * Return branch_id restriction for branch-scoped roles (e.g., branch_manager / salesperson / staff)
 * Super Admin, Admin, Accountant can view all branches unless filtered.
 */
function user_branch_scope(): ?int
{
    $user = current_user();
    if (!$user) {
        return null;
    }
    if (in_array($user['role_slug'], ['super_admin', 'admin', 'accountant'], true)) {
        return null;
    }
    return !empty($user['branch_id']) ? (int)$user['branch_id'] : null;
}
