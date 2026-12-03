<?php

namespace App\Filament\Resources\Prices;

use UnitEnum;
use App\Filament\Resources\Prices\Pages\ManagePrices;
use App\Models\Price;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PriceResource extends Resource
{
    protected static ?string $model = Price::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static string|UnitEnum|null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'Цены';

    protected static ?string $modelLabel = 'цена';

    protected static ?string $pluralModelLabel = 'Цены';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('group_code')
                    ->label('Группа')
                    ->options([
                        'it' => 'IT-услуги',
                        'tutoring' => 'Наставничество',
                    ])
                    ->required(),
                TextInput::make('name')
                    ->label('Название')
                    ->required()
                    ->maxLength(200),
                TextInput::make('price')
                    ->label('Цена (строка)')
                    ->required()
                    ->maxLength(80)
                    ->helperText('Например: от 5 000 ₽'),
                TextInput::make('amount_rub')
                    ->label('Числовая цена, ₽')
                    ->numeric()
                    ->helperText('Для JSON-LD. Можно оставить пустым.'),
                Toggle::make('is_from')
                    ->label('Цена «от»'),
                TextInput::make('sort_order')
                    ->label('Порядок')
                    ->numeric()
                    ->default(0),
                Toggle::make('is_published')
                    ->label('Опубликовано')
                    ->default(true),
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
                        'it' => 'IT',
                        'tutoring' => 'Наставничество',
                        default => $state,
                    }),
                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('price')
                    ->label('Цена')
                    ->searchable(),
                IconColumn::make('is_from')
                    ->label('«От»')
                    ->boolean(),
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
            'index' => ManagePrices::route('/'),
        ];
    }
}
