<?php

declare(strict_types=1);

$escape = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="ru">
<head><meta charset="utf-8"><title>Личный кабинет — Local Zoo</title></head>
<body>
<h1>Личный кабинет</h1>
<p>Вы вошли как <?= $escape((string) $user->name) ?> (<?= $escape((string) $user->email) ?>)</p>
<form method="post" action="/logout">
    <input type="hidden" name="_csrf" value="<?= $escape((string) $_SESSION['csrf_token']) ?>">
    <button type="submit">Выйти</button>
</form>
<p><a href="/">На главную</a></p>
</body>
</html>
