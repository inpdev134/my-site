<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Страница')
                    ->columns(2)
                    ->schema([
                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(60)
                            ->unique(ignoreRecord: true)
                            ->disabledOn('edit')
                            ->helperText('Формат: /, /it/, /tutoring/, /privacy/. Слэши по краям добавятся автоматически.'),
                        Select::make('template')
                            ->label('Шаблон')
                            ->options([
                                'index.html' => 'index.html — главная',
                                'it.html' => 'it.html — IT-услуги',
                                'tutoring.html' => 'tutoring.html — наставничество',
                                'page.html' => 'page.html — текстовая страница',
                                'stub.html' => 'stub.html — заглушка',
                            ])
                            ->required(),
                        TextInput::make('title')
                            ->label('Title / H1')
                            ->helperText('Для главной это только <title>; H1 берётся из «Полное ФИО владельца».')
                            ->required()
                            ->maxLength(200)
                            ->columnSpanFull(),
                        TextInput::make('description')
                            ->label('Meta description')
                            ->maxLength(400)
                            ->columnSpanFull(),
                        TextInput::make('robots')
                            ->label('Robots')
                            ->maxLength(80)
                            ->placeholder('noindex, nofollow'),
                        Toggle::make('is_published')
                            ->label('Опубликовано')
                            ->default(true),
                    ]),
                Section::make('Тело страницы (Markdown)')
                    ->schema([
                        Textarea::make('body_md')
                            ->label('Текст страницы (Markdown)')
                            ->rows(18)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
