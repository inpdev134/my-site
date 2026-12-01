<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Секретный гейт для nginx auth_request (деплой на reg.ru / self-hosted)
|--------------------------------------------------------------------------
| GET /?gate=1&k=<ключ> -> 204, если ключ совпадает с INPDEV_GATE_KEY, иначе 403.
| Ключ никогда не попадает в логи: nginx передаёт его только внутреннему
| запросу /_gate, наружу отдаётся лишь статус ответа.
*/
Route::get('/', function (\Illuminate\Http\Request $request) {
    if (!$request->query->has('gate')) {
        abort(404);
    }

    $expected = (string) env('INPDEV_GATE_KEY', '');
    $given = (string) $request->query->get('k', '');

    if ($expected !== '' && hash_equals($expected, $given)) {
        return response('', 204)
            ->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    return response('', 403)->header('Cache-Control', 'no-store');
});
