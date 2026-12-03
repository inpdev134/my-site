<?php

namespace App\Filament\Resources\SiteSettings;

use UnitEnum;
use App\Filament\Resources\SiteSettings\Pages\ManageSiteSettings;
use App\Models\SiteSetting;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SiteSettingResource extends Resource
{
    protected static ?string $model = SiteSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Настройки';

    protected static ?string $navigationLabel = 'Настройки сайта';

    protected static ?string $modelLabel = 'настройки сайта';

    protected static ?string $pluralModelLabel = 'Настройки сайта';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Настройки сайта')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Бренд и контакты')->schema([
                            TextInput::make('name')
                                ->label('Бренд')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('legacy')
                                ->label('Статус')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('owner_name_short')
                                ->label('Краткое имя владельца')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('owner_name_full')
                                ->label('Полное ФИО владельца')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('copyright_year')
                                ->label('Год в подвале')
                                ->required()
                                ->maxLength(10),
                            TextInput::make('city')
                                ->label('Город')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('city2')
                                ->label('Второй город')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('region')
                                ->label('Область')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('location_line')
                                ->label('Строка локации')
                                ->required()
                                ->maxLength(200)
                                ->columnSpanFull(),
                            TextInput::make('lead_endpoint')
                                ->label('Endpoint заявок')
                                ->required()
                                ->maxLength(100)
                                ->default('/lead.php'),
                            TextInput::make('email')
                                ->label('Email')
                                ->email()
                                ->maxLength(200),
                            TextInput::make('phone')
                                ->label('Телефон')
                                ->tel()
                                ->maxLength(50),
                            TextInput::make('phone_href')
                                ->label('Телефон для ссылки')
                                ->tel()
                                ->maxLength(200),
                            TextInput::make('telegram')
                                ->label('Telegram')
                                ->maxLength(500),
                            TextInput::make('max_url')
                                ->label('MAX')
                                ->url()
                                ->maxLength(500),
                            TextInput::make('vk_url')
                                ->label('VK')
                                ->url()
                                ->maxLength(500),
                            TextInput::make('github')
                                ->label('GitHub')
                                ->maxLength(500),
                            TextInput::make('inn')
                                ->label('ИНН')
                                ->maxLength(20),
                            TextInput::make('price_range')
                                ->label('Диапазон цен')
                                ->maxLength(50),
                            TextInput::make('cta_primary')
                                ->label('CTA: основная')
                                ->maxLength(200),
                            TextInput::make('cta_secondary')
                                ->label('CTA: вторая')
                                ->maxLength(200),
                            TextInput::make('cta_github')
                                ->label('CTA: GitHub')
                                ->maxLength(100),
                        ])->columns(2),
                        Tab::make('Главная')->schema([
                            TextInput::make('hero_kicker')
                                ->label('Kicker героя')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('home_hero_kicker')
                                ->label('Статус-строка героя')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('home_hero_role')
                                ->label('Роль под H1')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('home_music_kicker')
                                ->label('Kicker «Вне кода»')
                                ->required()
                                ->maxLength(100),
                            TextArea::make('subhead')
                                ->label('Лид под H1')
                                ->required()
                                ->rows(3)
                                ->columnSpanFull(),
                            TextArea::make('about_text')
                                ->label('Текст «Кто я»')
                                ->required()
                                ->rows(5)
                                ->columnSpanFull(),
                            TextArea::make('about_music')
                                ->label('Текст «Вне кода»')
                                ->required()
                                ->rows(4)
                                ->columnSpanFull(),
                            TextInput::make('home_who_kicker')
                                ->label('Kicker «Кто я»')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('home_who_title')
                                ->label('Заголовок «Кто я»')
                                ->required()
                                ->maxLength(200),
                            TextArea::make('home_who_more')
                                ->label('Дополнительно «Кто я»')
                                ->required()
                                ->rows(3)
                                ->columnSpanFull(),
                            TextInput::make('home_dirs_kicker')
                                ->label('Kicker направлений')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('home_dirs_title')
                                ->label('Заголовок направлений')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('home_it_title')
                                ->label('IT-направление')
                                ->required()
                                ->maxLength(100),
                            TextArea::make('home_it_desc')
                                ->label('IT-описание')
                                ->required()
                                ->rows(3)
                                ->columnSpanFull(),
                            TextInput::make('home_it_price')
                                ->label('IT-цена')
                                ->required()
                                ->maxLength(50),
                            TextInput::make('home_tutoring_title')
                                ->label('Наставничество')
                                ->required()
                                ->maxLength(100),
                            TextArea::make('home_tutoring_desc')
                                ->label('Описание наставничества')
                                ->required()
                                ->rows(3)
                                ->columnSpanFull(),
                            TextInput::make('home_tutoring_price')
                                ->label('Цена наставничества')
                                ->required()
                                ->maxLength(50),
                            TextInput::make('home_contacts_kicker')
                                ->label('Kicker контактов')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('home_contacts_title')
                                ->label('Заголовок контактов')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('music_card_title')
                                ->label('Заголовок карточки музыки')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('music_card_cta')
                                ->label('Кнопка карточки музыки')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('music_url')
                                ->label('Ссылка на музыку')
                                ->url()
                                ->maxLength(500),
                        ])->columns(2),
                        Tab::make('IT-услуги')->schema([
                            TextInput::make('it_hero_kicker')
                                ->label('Kicker героя')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('it_hero_title')
                                ->label('Заголовок героя')
                                ->required()
                                ->maxLength(200),
                            TextArea::make('it_hero_lede')
                                ->label('Лид героя')
                                ->required()
                                ->rows(3)
                                ->columnSpanFull(),
                            TextInput::make('it_hero_cta')
                                ->label('CTA героя')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('it_hero_cta_secondary')
                                ->label('Второй CTA героя')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('it_services_kicker')
                                ->label('Kicker услуг')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('it_services_title')
                                ->label('Заголовок услуг')
                                ->required()
                                ->maxLength(200),
                            TextArea::make('it_services_lead')
                                ->label('Лид услуг')
                                ->required()
                                ->rows(3)
                                ->columnSpanFull(),
                            TextInput::make('it_steps_kicker')
                                ->label('Kicker этапов')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('it_steps_title')
                                ->label('Заголовок этапов')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('it_cases_kicker')
                                ->label('Kicker кейсов')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('it_cases_title')
                                ->label('Заголовок кейсов')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('it_prices_kicker')
                                ->label('Kicker цен')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('it_prices_title')
                                ->label('Заголовок цен')
                                ->required()
                                ->maxLength(200),
                            TextArea::make('it_prices_note')
                                ->label('Примечание к ценам')
                                ->required()
                                ->rows(3)
                                ->columnSpanFull(),
                            TextInput::make('it_faq_kicker')
                                ->label('Kicker FAQ')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('it_faq_title')
                                ->label('Заголовок FAQ')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('it_cta_title')
                                ->label('Заголовок CTA')
                                ->required()
                                ->maxLength(200),
                            TextArea::make('it_cta_text')
                                ->label('Текст CTA')
                                ->required()
                                ->rows(3)
                                ->columnSpanFull(),
                            TextArea::make('services_intro')
                                ->label('Вступление к услугам')
                                ->rows(3)
                                ->columnSpanFull(),
                            TextInput::make('terminal_offstage_cmd')
                                ->label('Терминал: команда')
                                ->maxLength(200),
                            TextInput::make('terminal_offstage_out')
                                ->label('Терминал: вывод')
                                ->maxLength(200),
                        ])->columns(2),
                        Tab::make('Наставничество')->schema([
                            TextInput::make('tutoring_hero_kicker')
                                ->label('Kicker героя')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('tutoring_hero_title')
                                ->label('Заголовок героя')
                                ->required()
                                ->maxLength(200),
                            TextArea::make('tutoring_hero_lede')
                                ->label('Лид героя')
                                ->required()
                                ->rows(3)
                                ->columnSpanFull(),
                            TextInput::make('tutoring_hero_cta')
                                ->label('CTA героя')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('tutoring_aud_kicker')
                                ->label('Kicker аудитории')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('tutoring_aud_title')
                                ->label('Заголовок аудитории')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('tutoring_steps_kicker')
                                ->label('Kicker этапов')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('tutoring_steps_title')
                                ->label('Заголовок этапов')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('tutoring_case_kicker')
                                ->label('Kicker кейса')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('tutoring_case_title')
                                ->label('Заголовок кейса')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('tutoring_prices_kicker')
                                ->label('Kicker цен')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('tutoring_prices_title')
                                ->label('Заголовок цен')
                                ->required()
                                ->maxLength(200),
                            TextArea::make('tutoring_prices_note')
                                ->label('Примечание к ценам')
                                ->required()
                                ->rows(3)
                                ->columnSpanFull(),
                            TextInput::make('tutoring_faq_kicker')
                                ->label('Kicker FAQ')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('tutoring_faq_title')
                                ->label('Заголовок FAQ')
                                ->required()
                                ->maxLength(200),
                            TextInput::make('tutoring_cta_title')
                                ->label('Заголовок CTA')
                                ->required()
                                ->maxLength(200),
                            TextArea::make('tutoring_cta_text')
                                ->label('Текст CTA')
                                ->required()
                                ->rows(3)
                                ->columnSpanFull(),
                            TextArea::make('cancellation')
                                ->label('Правила отмены занятий')
                                ->rows(3)
                                ->columnSpanFull(),
                            TextArea::make('tutoring_intro')
                                ->label('Вступление')
                                ->rows(3)
                                ->columnSpanFull(),
                            TextInput::make('tutoring_card_title')
                                ->label('Заголовок карточки')
                                ->maxLength(200),
                            TextArea::make('tutoring_card_desc')
                                ->label('Описание карточки')
                                ->rows(3)
                                ->columnSpanFull(),
                        ])->columns(2),
                        Tab::make('Медиа')->schema([
                            TextInput::make('video_src')
                                ->label('Видео')
                                ->maxLength(500),
                            TextInput::make('video_poster')
                                ->label('Постер видео')
                                ->maxLength(500),
                            TextInput::make('video_poster_width')
                                ->label('Ширина постера')
                                ->numeric()
                                ->default(1280),
                            TextInput::make('video_poster_height')
                                ->label('Высота постера')
                                ->numeric()
                                ->default(720),
                            TextInput::make('portrait_src')
                                ->label('Портрет')
                                ->maxLength(500),
                            TextInput::make('portrait_alt')
                                ->label('Alt портрета')
                                ->maxLength(200)
                                ->default('Портрет'),
                            TextInput::make('portrait_width')
                                ->label('Ширина портрета')
                                ->numeric()
                                ->default(960),
                            TextInput::make('portrait_height')
                                ->label('Высота портрета')
                                ->numeric()
                                ->default(1200),
                        ])->columns(2),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Бренд')
                    ->searchable(),
                TextColumn::make('owner_name_short')
                    ->label('Краткое имя')
                    ->searchable(),
                TextColumn::make('owner_name_full')
                    ->label('Полное ФИО')
                    ->searchable(),
                TextColumn::make('city')
                    ->label('Город'),
                TextColumn::make('copyright_year')
                    ->label('Год'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSiteSettings::route('/'),
        ];
    }
}
