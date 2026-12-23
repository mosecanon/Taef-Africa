<?php
/**
 * ONE-TIME admin account creation for TAEF 2027.
 * Creates/updates the account kellydenies@taef.africa (password: admin123)
 * and then deletes itself. Safe to deploy once; never re-runs.
 */
declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');

$username = 'kellydenies@taef.africa';
$email = 'kellydenies@taef.africa';
$password = 'admin123';
$role = 'admin';

try {
    require_once __DIR__ . '/src/Database.php';
    $pdo = App\Database::getConnection();

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare('SELECT id FROM admin_users WHERE username = :u OR email = :e LIMIT 1');
    $stmt->execute([':u' => $username, ':e' => $email]);
    $existing = $stmt->fetchColumn();

    if ($existing !== false) {
        $upd = $pdo->prepare('UPDATE admin_users SET password_hash = :h, role = :r WHERE id = :id');
        $upd->execute([':h' => $hash, ':r' => $role, ':id' => $existing]);
        echo "Admin account updated: {$username} (id {$existing})\n";
    } else {
        $ins = $pdo->prepare('INSERT INTO admin_users (username, email, password_hash, role) VALUES (:u, :e, :h, :r)');
        $ins->execute([':u' => $username, ':e' => $email, ':h' => $hash, ':r' => $role]);
        echo "Admin account created: {$username} (id " . $pdo->lastInsertId() . ")\n";
    }

    echo "Role: {$role}\n";
    echo "Self-deleting script...\n";
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
} finally {
    @unlink(__FILE__);
}
