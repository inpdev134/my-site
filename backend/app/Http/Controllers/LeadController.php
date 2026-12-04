<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Services\LeadNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    public function store(Request $request, LeadNotifier $notifier)
    {
        if (! empty($request->input('website'))) {
            return view('leads.thanks');
        }

        $ip = $request->ip() ?? 'unknown';
        $type = $request->input('lead_type') === Lead::TYPE_TUTORING
            ? Lead::TYPE_TUTORING
            : Lead::TYPE_IT;
        $key = 'lead:'.$type.':'.hash('sha256', $ip);

        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->view('leads.error', [
                'errors' => collect(['Слишком много попыток. Попробуйте позже.']),
            ], 429);
        }

        RateLimiter::hit($key, 600);

        $validator = Validator::make($request->all(), [
            'lead_type' => ['required', Rule::in([Lead::TYPE_IT, Lead::TYPE_TUTORING])],
            'name' => ['required', 'string', 'max:80'],
            'contact' => ['required', 'string', 'max:255'],
            'service' => ['nullable', 'string', 'max:120'],
            'audience' => ['nullable', 'string', 'max:120'],
            'format' => ['nullable', Rule::in(['online', 'offline', 'any'])],
            'message' => ['required', 'string', 'max:2000'],
            'consent' => ['accepted'],
        ], [
            'required' => 'Заполните поле «:attribute».',
            'max' => 'Поле «:attribute» слишком длинное.',
            'string' => 'Поле «:attribute» заполнено некорректно.',
            'in' => 'Поле «:attribute» заполнено некорректно.',
            'accepted' => 'Необходимо согласие на обработку персональных данных.',
        ], [
            'lead_type' => 'тип заявки',
            'name' => 'имя',
            'contact' => 'контакт',
            'service' => 'услуга',
            'audience' => 'кто учится',
            'format' => 'формат',
            'message' => 'сообщение',
            'consent' => 'согласие на обработку данных',
        ]);

        if ($validator->fails()) {
            return response()->view('leads.error', [
                'errors' => collect($validator->errors()->all()),
            ], 422);
        }

        $data = $validator->validated();

        $lead = Lead::create([
            'lead_type' => $data['lead_type'],
            'name' => $data['name'],
            'contact' => $data['contact'],
            'service' => $data['service'] ?? null,
            'audience' => $data['audience'] ?? null,
            'format' => $data['format'] ?? null,
            'message' => $data['message'],
            'source' => Str::limit((string) $request->headers->get('referer'), 255),
            'user_agent' => Str::limit((string) $request->userAgent(), 255),
            'ip_hash' => hash('sha256', $ip),
        ]);

        $notifier->send($lead);

        return view('leads.thanks', [
            'callNotice' => $this->contactHasPhone((string) $data['contact']),
        ]);
    }

    private function contactHasPhone(string $contact): bool
    {
        $contact = trim($contact);
        if ($contact === '' || filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $digits = preg_replace('/\D+/', '', $contact) ?? '';

        return strlen($digits) >= 7;
    }
}
