<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;

final class MetricsController extends AbstractController
{
    public function index(): void
    {
        header('Content-Type: text/plain; version=0.0.4; charset=utf-8');

        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM sessions WHERE expires_at <= :now'
        );
        $stmt->execute(['now' => time()]);

        $expired = (int) $stmt->fetchColumn();

        echo "# HELP local_zoo_expired_sessions Number of expired sessions\n";
        echo "# TYPE local_zoo_expired_sessions gauge\n";
        echo "local_zoo_expired_sessions {$expired}\n";
    }
}
