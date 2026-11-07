<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

$pdo = Database::connect();

$stmt = $pdo->prepare(
    'DELETE FROM sessions WHERE expires_at <= :now'
);

$stmt->execute(['now' => time()]);

echo sprintf(
    "[%s] Deleted expired sessions: %d\n",
    date('c'),
    $stmt->rowCount()
);
