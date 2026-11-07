<?php

declare(strict_types=1);

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= h((string) $appName) ?></title>

    <style>
        body {
            font-family: system-ui, sans-serif;
            max-width: 720px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin: 1rem 0;
        }

        th, td {
            border: 1px solid #ddd;
            padding: .4rem .6rem;
        }

        th {
            background: #f0f0f0;
        }

        .ok {
            color: #0a7a2f;
        }

        .fail {
            color: #b00020;
        }
    </style>
</head>

<body>
    <h1>Local Zoo — Eloquent + Monolog</h1>

    <ul>
        <li>
            PHP: <?= h($phpVersion) ?>
        </li>

        <li>
            pdo_pgsql:
            <span class="<?= $hasPdoPgsql ? 'ok' : 'fail' ?>">
                <?= $hasPdoPgsql ? 'ok' : 'нет' ?>
            </span>
        </li>

        <li>
            DB:
            <span class="<?= $dbError ? 'fail' : 'ok' ?>">
                <?= h($dbError ?? $dbVersion ?? '') ?>
            </span>
        </li>

        <li>
            Посещений в текущей сессии:
            <?= (int) $visits ?>
        </li>
    </ul>

    <h2>demo (Eloquent)</h2>

    <?php if ($rows): ?>
        <table>
            <tr>
                <th>id</th>
                <th>создано</th>
                <th>note</th>
            </tr>

            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= h((string) $row['id']) ?></td>
                    <td><?= h((string) $row['created_at']) ?></td>
                    <td><?= h((string) $row['note']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p>Нет данных.</p>
    <?php endif; ?>

    <form method="post" action="/">
        <input
            type="text"
            name="note"
            required
            maxlength="500"
            placeholder="Новая запись"
        >

        <button type="submit">
            Добавить
        </button>
    </form>
</body>
</html>
