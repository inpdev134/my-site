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

        $this->telegram($text, $lead);
        $this->email($text, $lead);
    }

    private function telegram(string $text, Lead $lead): void
    {
        $token = (string) config('services.telegram.bot_token', '');
        $chat = $this->telegramChat($lead);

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

    private function email(string $text, Lead $lead): void
    {
        $to = $this->emailTo($lead);

        if ($to === '') {
            return;
        }

        try {
            Mail::raw($text, fn ($message) => $message
                ->to($to)
                ->subject($this->subject($lead)));
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function telegramChat(Lead $lead): string
    {
        if ($lead->lead_type === Lead::TYPE_TUTORING) {
            return (string) (config('services.telegram.tutoring_chat_id') ?: config('services.telegram.chat_id', ''));
        }

        return (string) (config('services.telegram.it_chat_id') ?: config('services.telegram.chat_id', ''));
    }

    private function emailTo(Lead $lead): string
    {
        if ($lead->lead_type === Lead::TYPE_TUTORING) {
            return (string) (config('services.lead.tutoring_email_to') ?: config('services.lead.email_to', ''));
        }

        return (string) (config('services.lead.it_email_to') ?: config('services.lead.email_to', ''));
    }

    private function subject(Lead $lead): string
    {
        return $lead->lead_type === Lead::TYPE_TUTORING
            ? 'Новая заявка: наставничество inpdev'
            : 'Новая заявка: IT-услуги inpdev';
    }

    private function text(Lead $lead): string
    {
        return implode("\n", array_filter([
            $this->subject($lead),
            'Тип: '.($lead->lead_type === Lead::TYPE_TUTORING ? 'наставничество' : 'IT-услуги'),
            'Имя: '.$lead->name,
            'Контакт: '.$lead->contact,
            'Услуга: '.($lead->service ?: 'не указана'),
            $lead->audience ? 'Кто учится: '.$lead->audience : null,
            $lead->format ? 'Формат: '.$lead->format : null,
            'Сообщение: '.$lead->message,
            'Время: '.$lead->created_at?->format('d.m.Y H:i'),
        ]));
    }
}
