<?php

namespace App\Filament\Resources\ContentLists;

use UnitEnum;
use App\Filament\Resources\ContentLists\Pages\ManageContentLists;
use App\Models\ContentList;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContentListResource extends Resource
{
    protected static ?string $model = ContentList::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string|UnitEnum|null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'Списки';

    protected static ?string $modelLabel = 'список';

    protected static ?string $pluralModelLabel = 'Списки';

    protected static ?int $navigationSort = 9;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Код')
                    ->required()
                    ->maxLength(60)
                    ->disabledOn('edit')
                    ->helperText('knows_about, it_stack, tutoring_formats, social'),
                TextInput::make('title')
                    ->label('Название')
                    ->maxLength(200),
                Repeater::make('items')
                    ->label('Элементы')
                    ->relationship()
                    ->schema([
                        TextInput::make('value')
                            ->label('Значение')
                            ->required()
                            ->maxLength(300),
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
                TextColumn::make('code')
                    ->label('Код')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Название')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('items_count')
                    ->label('Элементов')
                    ->counts('items'),
            ])
            ->defaultSort('code')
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
            'index' => ManageContentLists::route('/'),
        ];
    }
}
