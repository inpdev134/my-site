<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Services\LeadNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class LeadController extends Controller
{
    public function store(Request $request, LeadNotifier $notifier)
    {
        if (! empty($request->input('website'))) {
            return view('leads.thanks');
        }

        $ip = $request->ip() ?? 'unknown';
        $key = 'lead:'.hash('sha256', $ip);

        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->view('leads.error', [
                'errors' => collect(['Слишком много попыток. Попробуйте позже.']),
            ], 429);
        }

        RateLimiter::hit($key, 600);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:80'],
            'contact' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
            'service' => ['nullable', 'string', 'max:120'],
        ], [
            'required' => 'Заполните поле «:attribute».',
            'max' => 'Поле «:attribute» слишком длинное.',
            'string' => 'Поле «:attribute» заполнено некорректно.',
        ], [
            'name' => 'имя',
            'contact' => 'контакт',
            'message' => 'сообщение',
            'service' => 'услуга',
        ]);

        if ($validator->fails()) {
            return response()->view('leads.error', [
                'errors' => collect($validator->errors()->all()),
            ], 422);
        }

        $data = $validator->validated();

        $lead = Lead::create([
            'name' => $data['name'],
            'contact' => $data['contact'],
            'message' => $data['message'],
            'service' => $data['service'] ?? null,
            'source' => Str::limit((string) $request->headers->get('referer'), 255),
            'user_agent' => Str::limit((string) $request->userAgent(), 255),
            'ip_hash' => hash('sha256', $ip),
        ]);

        $notifier->send($lead);

        return view('leads.thanks');
    }
}
