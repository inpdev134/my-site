<?php

namespace App\Filament\Resources\ListItems;

use App\Filament\Resources\ListItems\Pages\ManageListItems;
use App\Models\ListItem;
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

class ListItemResource extends Resource
{
    protected static ?string $model = ListItem::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('list_code')
                    ->label('Список')
                    ->relationship('list', 'title')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('value')
                    ->label('Значение')
                    ->required()
                    ->maxLength(300),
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
                TextColumn::make('list_code')
                    ->label('Список')
                    ->badge()
                    ->searchable(),
                TextColumn::make('value')
                    ->label('Значение')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->numeric()
                    ->sortable(),
            ])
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
            'index' => ManageListItems::route('/'),
        ];
    }
}
