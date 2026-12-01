<?php

namespace App\Console\Commands;

use App\Models\Lead;
use Illuminate\Console\Command;

class ExportLeadsCommand extends Command
{
    protected $signature = 'leads:export {--from=} {--to=}';

    protected $description = 'Выгрузить заявки в CSV';

    public function handle(): int
    {
        $query = Lead::query()
            ->when($this->option('from'), fn ($q, $from) => $q->where('created_at', '>=', $from))
            ->when($this->option('to'), fn ($q, $to) => $q->where('created_at', '<=', $to))
            ->orderBy('id');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['id', 'created_at', 'name', 'contact', 'service', 'message']);

        foreach ($query->cursor() as $lead) {
            fputcsv($out, [
                $lead->id,
                $lead->created_at?->format('c'),
                $lead->name,
                $lead->contact,
                $lead->service,
                $lead->message,
            ]);
        }

        fclose($out);

        return self::SUCCESS;
    }
}
