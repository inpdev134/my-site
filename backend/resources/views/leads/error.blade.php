<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Заявка не отправлена — inpdev</title>
  <link rel="stylesheet" href="/main.css">
</head>
<body>
  <main id="main" class="wrap form-result">
    <h1>Заявка не отправлена</h1>
    <ul>
      @foreach ($errors as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
    <p><a class="btn btn--outline" href="/#contacts">Вернуться и исправить</a></p>
  </main>
</body>
</html>
