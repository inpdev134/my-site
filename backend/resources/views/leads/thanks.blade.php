<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Заявка принята — inpdev</title>
  <link rel="stylesheet" href="/main.css">
</head>
<body>
  <main id="main" class="wrap form-result">
    <h1>Заявка принята</h1>
    <p>Спасибо! Я посмотрю сообщение и отвечу в ближайшее время.</p>
    @if ($callNotice ?? false)
      <p class="call-notice" role="status">Поступит звонок с номера +7 (915) ***–*6–91</p>
    @endif
    <p><a class="btn btn--outline" href="/#contacts">Вернуться на сайт</a></p>
  </main>
</body>
</html>
