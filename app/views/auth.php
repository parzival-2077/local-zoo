<?php

declare(strict_types=1);

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$csrf = (string) ($_SESSION['csrf_token'] ?? '');
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($title) ?> — Local Zoo</title>
    <style>
        body { font: 16px system-ui, sans-serif; max-width: 460px; margin: 50px auto; padding: 0 16px; }
        label { display: block; margin: 14px 0; }
        input { display: block; box-sizing: border-box; width: 100%; padding: 10px; margin-top: 5px; }
        .error { color: #a00; font-size: 14px; }
        button { padding: 10px 20px; cursor: pointer; }
    </style>
</head>
<body>
<h1><?= $escape($title) ?></h1>
<form action="<?= $escape($action) ?>" method="post">
    <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
    <?php if ($register): ?>
        <label>Имя <input name="name" required maxlength="255" value="<?= $escape((string) ($old['name'] ?? '')) ?>"></label>
        <?php if (isset($errors['name'])): ?><p class="error"><?= $escape($errors['name']) ?></p><?php endif; ?>
    <?php endif; ?>
    <label>Email <input type="email" name="email" required maxlength="255" value="<?= $escape((string) ($old['email'] ?? '')) ?>"></label>
    <?php if (isset($errors['email'])): ?><p class="error"><?= $escape($errors['email']) ?></p><?php endif; ?>
    <label>Пароль <input type="password" name="password" required></label>
    <?php if (isset($errors['password'])): ?><p class="error"><?= $escape($errors['password']) ?></p><?php endif; ?>
    <?php if ($register): ?>
        <label>Повторите пароль <input type="password" name="password_confirmation" required></label>
        <?php if (isset($errors['password_confirmation'])): ?><p class="error"><?= $escape($errors['password_confirmation']) ?></p><?php endif; ?>
    <?php endif; ?>
    <?php if (isset($errors['credentials'])): ?><p class="error"><?= $escape($errors['credentials']) ?></p><?php endif; ?>
    <button type="submit"><?= $escape($title) ?></button>
</form>
<p><a href="<?= $register ? '/login' : '/register' ?>"><?= $register ? 'Уже есть аккаунт? Войти' : 'Нет аккаунта? Зарегистрироваться' ?></a></p>
<p><a href="/">На главную</a></p>
</body>
</html>
