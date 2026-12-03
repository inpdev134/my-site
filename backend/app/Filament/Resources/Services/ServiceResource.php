<?php

namespace App\Filament\Resources\Services;

use UnitEnum;
use App\Filament\Resources\Services\Pages\ManageServices;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'Услуги';

    protected static ?string $modelLabel = 'услуга';

    protected static ?string $pluralModelLabel = 'Услуги';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('group_code')
                    ->label('Группа')
                    ->options([
                        'it_services' => 'IT-услуги',
                        'services' => 'Наставничество',
                    ])
                    ->required(),
                TextInput::make('title')
                    ->label('Заголовок карточки')
                    ->required()
                    ->maxLength(200),
                TextInput::make('audience')
                    ->label('Для кого')
                    ->maxLength(200),
                TextInput::make('price')
                    ->label('Цена (строка)')
                    ->maxLength(80),
                TextInput::make('sort_order')
                    ->label('Порядок')
                    ->numeric()
                    ->default(0),
                Toggle::make('is_published')
                    ->label('Опубликовано')
                    ->default(true),
                Repeater::make('items')
                    ->label('Пункты списка')
                    ->relationship()
                    ->schema([
                        TextInput::make('item')
                            ->label('Пункт')
                            ->required()
                            ->maxLength(200),
                        TextInput::make('sort_order')
                            ->label('Порядок')
                            ->numeric()
                            ->default(0),
                    ])
                    ->orderColumn('sort_order')
                    ->defaultItems(1)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('group_code')
                    ->label('Группа')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'it_services' => 'IT',
                        'services' => 'Наставничество',
                        default => $state,
                    }),
                TextColumn::make('title')
                    ->label('Заголовок')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('price')
                    ->label('Цена'),
                TextColumn::make('items_count')
                    ->label('Пунктов')
                    ->counts('items'),
                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label('Опубликовано')
                    ->boolean(),
            ])
            ->defaultSort('group_code')
            ->reorderable('sort_order')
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
            'index' => ManageServices::route('/'),
        ];
    }
}
