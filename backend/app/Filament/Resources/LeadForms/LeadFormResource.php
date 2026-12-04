<?php

namespace App\Filament\Resources\LeadForms;

use UnitEnum;
use App\Filament\Resources\LeadForms\Pages\ManageLeadForms;
use App\Models\LeadForm;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LeadFormResource extends Resource
{
    protected static ?string $model = LeadForm::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'Формы заявок';

    protected static ?string $modelLabel = 'форма заявки';

    protected static ?string $pluralModelLabel = 'Формы заявок';

    protected static ?int $navigationSort = 11;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Форма заявки')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Основное')->schema([
                            Select::make('page_slug')
                                ->label('Страница')
                                ->options(fn (): array => Page::query()->orderBy('slug')->pluck('title', 'slug')->all())
                                ->searchable()
                                ->required()
                                ->disabledOn('edit'),
                            Select::make('lead_type')
                                ->label('Тип заявки')
                                ->options([
                                    'it' => 'IT-услуги',
                                    'tutoring' => 'Наставничество',
                                ])
                                ->required(),
                            Select::make('price_group')
                                ->label('Группа цен')
                                ->options([
                                    'it' => 'IT-услуги',
                                    'tutoring' => 'Наставничество',
                                ])
                                ->required(),
                            TextInput::make('service_type')
                                ->label('serviceType (JSON-LD)')
                                ->required()
                                ->maxLength(300),
                            Textarea::make('lead')
                                ->label('Вводный текст формы')
                                ->required()
                                ->rows(3)
                                ->columnSpanFull(),
                            TagsInput::make('services')
                                ->label('Варианты услуг')
                                ->required()
                                ->helperText('По одному варианту; хранится как JSON-массив, не нужно редактировать скобки и кавычки.')
                                ->columnSpanFull(),
                        ]),
                        Tab::make('Подписи полей')->schema([
                            TextInput::make('name_label')
                                ->label('Поле «Имя»')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('contact_label')
                                ->label('Поле «Контакт»')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('service_label')
                                ->label('Поле «Услуга»')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('audience_label')
                                ->label('Поле «Аудитория»')
                                ->maxLength(100),
                            TextInput::make('format_label')
                                ->label('Поле «Формат»')
                                ->maxLength(100),
                            TextInput::make('message_label')
                                ->label('Поле «Сообщение»')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('submit_label')
                                ->label('Кнопка отправки')
                                ->required()
                                ->maxLength(100),
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('page_slug')
                    ->label('Страница')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('lead_type')
                    ->label('Тип')
                    ->badge(),
                TextColumn::make('service_type')
                    ->label('serviceType')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('lead')
                    ->label('Вводный текст')
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('submit_label')
                    ->label('Кнопка'),
            ])
            ->defaultSort('page_slug')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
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
            'index' => ManageLeadForms::route('/'),
        ];
    }
}
