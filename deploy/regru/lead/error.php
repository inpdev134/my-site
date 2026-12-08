<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Заявка не отправлена — inpdev</title>
  <link rel="stylesheet" href="/main.css">
  <meta name="robots" content="noindex, nofollow">
</head>
<body>
  <main id="main" class="wrap form-result">
    <h1>Заявка не отправлена</h1>
    <ul>
      <?php foreach ($errors as $error): ?>
        <li><?= htmlspecialchars((string) $error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
      <?php endforeach; ?>
    </ul>
    <p><a class="btn btn-outline" href="/#request">Вернуться и исправить</a></p>
  </main>
</body>
</html>
