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
    <p>Спасибо! Я посмотрю сообщение и отвечу в ближайшее время.</p>
    <?php if (!empty($callNotice)): ?>
      <p class="call-notice" role="status">Поступит звонок с номера +7 (915) ***–*6–91</p>
    <?php endif; ?>
    <p><a class="btn btn--outline" href="/">Вернуться на сайт</a></p>
  </main>
</body>
</html>
