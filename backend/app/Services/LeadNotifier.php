<?php

namespace App\Services;

use App\Models\Lead;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Throwable;

class LeadNotifier
{
    public function send(Lead $lead): void
    {
        $text = $this->text($lead);

        $this->telegram($text);
        $this->email($text);
    }

    private function telegram(string $text): void
    {
        $token = (string) config('services.telegram.bot_token', '');
        $chat = (string) config('services.telegram.chat_id', '');

        if ($token === '' || $chat === '') {
            return;
        }

        try {
            Http::timeout(5)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chat,
                    'text' => $text,
                    'disable_web_page_preview' => true,
                ])
                ->throw();
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function email(string $text): void
    {
        $to = (string) config('services.lead.email_to', '');

        if ($to === '') {
            return;
        }

        try {
            Mail::raw($text, fn ($message) => $message
                ->to($to)
                ->subject('Новая заявка с inpdev.ru'));
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function text(Lead $lead): string
    {
        return implode("\n", [
            'Новая заявка с inpdev.ru',
            'Имя: '.$lead->name,
            'Контакт: '.$lead->contact,
            'Услуга: '.($lead->service ?: 'не указана'),
            'Сообщение: '.$lead->message,
            'Время: '.$lead->created_at?->format('d.m.Y H:i'),
        ]);
    }
}
