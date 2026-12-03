<?php

namespace App\Filament\Resources\Facts;

use UnitEnum;
use App\Filament\Resources\Facts\Pages\ManageFacts;
use App\Models\Fact;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FactResource extends Resource
{
    protected static ?string $model = Fact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'Факты';

    protected static ?string $modelLabel = 'факт';

    protected static ?string $pluralModelLabel = 'Факты';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('group_code')
                    ->label('Группа')
                    ->options([
                        'who_facts' => 'Кто я',
                        'it_facts' => 'IT-услуги',
                        'tutoring_facts' => 'Наставничество',
                    ])
                    ->required(),
                TextInput::make('value')
                    ->label('Значение')
                    ->required()
                    ->maxLength(120),
                TextInput::make('label')
                    ->label('Подпись')
                    ->required()
                    ->maxLength(200),
                TextInput::make('sort_order')
                    ->label('Порядок')
                    ->numeric()
                    ->default(0),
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
                        'who_facts' => 'Кто я',
                        'it_facts' => 'IT',
                        'tutoring_facts' => 'Наставничество',
                        default => $state,
                    })
                    ->sortable(),
                TextColumn::make('value')
                    ->label('Значение')
                    ->searchable(),
                TextColumn::make('label')
                    ->label('Подпись')
                    ->searchable(),
                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->numeric()
                    ->sortable(),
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
            'index' => ManageFacts::route('/'),
        ];
    }
}
