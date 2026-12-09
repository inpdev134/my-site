<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Заявка принята — inpdev</title>
  <link rel="stylesheet" href="/main.css">
  <meta name="robots" content="noindex, nofollow">
</head>
<body>
  <main id="main" class="wrap form-result">
    <h1>Заявка принята</h1>
    <p>Спасибо. Я посмотрю сообщение и отвечу.</p>

    <?php $contactType = $contactType ?? 'unknown'; ?>
    <?php $recall = $recall ?? false; ?>

    <?php if ($contactType === 'phone'): ?>
      <?php if ($recall): ?>
        <p class="call-notice" role="status">Поступит звонок с номера +7 (915) ***-**-91</p>
      <?php else: ?>
        <p role="status">Заявка принята. Звонить не буду.</p>
      <?php endif; ?>
    <?php else: ?>
      <p>Мои контакты, если удобно написать напрямую:</p>
      <ul class="contacts">
        <li><span>Почта</span><a href="mailto:nevermindwano@yandex.ru">nevermindwano@yandex.ru</a></li>
        <li><span>Telegram</span><a href="https://t.me/NevermindWano" target="_blank" rel="noopener">@NevermindWano</a></li>
        <li><span>MAX</span><a href="https://max.ru/u/f9LHodD0cOJGY3jwvLaNsBL6Axo2sMWfCscUeelxH73saOS0RB1AmPgXtZ0" target="_blank" rel="noopener">Профиль</a></li>
      </ul>
    <?php endif; ?>

    <p><a class="btn btn-outline" href="/">Вернуться на сайт</a></p>
  </main>
</body>
</html>
