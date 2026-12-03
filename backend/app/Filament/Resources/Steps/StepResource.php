<?php

namespace App\Filament\Resources\Steps;

use UnitEnum;
use App\Filament\Resources\Steps\Pages\ManageSteps;
use App\Models\Step;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StepResource extends Resource
{
    protected static ?string $model = Step::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'Этапы работы';

    protected static ?string $modelLabel = 'этап';

    protected static ?string $pluralModelLabel = 'Этапы работы';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('group_code')
                    ->label('Группа')
                    ->options([
                        'steps_it' => 'IT-услуги',
                        'steps' => 'Наставничество',
                    ])
                    ->required(),
                TextInput::make('title')
                    ->label('Заголовок')
                    ->required()
                    ->maxLength(200)
                    ->columnSpanFull(),
                Textarea::make('text')
                    ->label('Текст')
                    ->required()
                    ->rows(4)
                    ->columnSpanFull(),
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
                        'steps_it' => 'IT',
                        'steps' => 'Наставничество',
                        default => $state,
                    }),
                TextColumn::make('title')
                    ->label('Заголовок')
                    ->searchable()
                    ->wrap(),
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
            'index' => ManageSteps::route('/'),
        ];
    }
}
