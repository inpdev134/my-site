<?php

namespace App\Filament\Resources\CaseItems;

use UnitEnum;
use App\Filament\Resources\CaseItems\Pages\ManageCaseItems;
use App\Models\CaseItem;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CaseItemResource extends Resource
{
    protected static ?string $model = CaseItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|UnitEnum|null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'Примеры задач';

    protected static ?string $modelLabel = 'пример задачи';

    protected static ?string $pluralModelLabel = 'Примеры задач';

    protected static ?int $navigationSort = 7;

    protected static bool $shouldRegisterNavigation = true;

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
                TextInput::make('sort_order')
                    ->label('Порядок')
                    ->numeric()
                    ->default(0),
                Textarea::make('task')
                    ->label('Задача')
                    ->required()
                    ->rows(3)
                    ->columnSpanFull(),
                Textarea::make('solution')
                    ->label('Решение')
                    ->required()
                    ->rows(3)
                    ->columnSpanFull(),
                Textarea::make('result')
                    ->label('Результат')
                    ->required()
                    ->rows(3)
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
                        'it' => 'IT',
                        'tutoring' => 'Наставничество',
                        default => $state,
                    }),
                TextColumn::make('task')
                    ->label('Задача')
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('result')
                    ->label('Результат')
                    ->limit(60)
                    ->toggleable(isToggledHiddenByDefault: true),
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
            'index' => ManageCaseItems::route('/'),
        ];
    }
}
