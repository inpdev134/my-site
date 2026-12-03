<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Страница')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('slug')
                            ->label('Slug'),
                        TextEntry::make('template')
                            ->label('Шаблон'),
                        TextEntry::make('title')
                            ->label('Title / H1')
                            ->columnSpanFull(),
                        TextEntry::make('description')
                            ->label('Meta description')
                            ->placeholder('—')
                            ->columnSpanFull(),
                        TextEntry::make('robots')
                            ->label('Robots')
                            ->placeholder('—'),
                        IconEntry::make('is_published')
                            ->label('Опубликовано')
                            ->boolean(),
                    ]),
                Section::make('Тело страницы')
                    ->schema([
                        TextEntry::make('body_md')
                            ->hiddenLabel()
                            ->markdown()
                            ->placeholder('—'),
                    ]),
            ]);
    }
}
