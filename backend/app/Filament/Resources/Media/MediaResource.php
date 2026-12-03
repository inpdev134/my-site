<?php

namespace App\Filament\Resources\Media;

use UnitEnum;
use App\Filament\Resources\Media\Pages\ManageMedia;
use App\Models\Media as MediaModel;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MediaResource extends Resource
{
    protected static ?string $model = MediaModel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'Медиа';

    protected static ?string $modelLabel = 'медиа';

    protected static ?string $pluralModelLabel = 'Медиа';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Код')
                    ->required()
                    ->maxLength(60)
                    ->disabledOn('edit')
                    ->helperText('portrait, video_poster, og'),
                TextInput::make('src')
                    ->label('Путь / URL')
                    ->required()
                    ->maxLength(500)
                    ->columnSpanFull(),
                TextInput::make('alt')
                    ->label('Alt')
                    ->maxLength(200),
                TextInput::make('width')
                    ->label('Ширина')
                    ->numeric(),
                TextInput::make('height')
                    ->label('Высота')
                    ->numeric(),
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
                TextColumn::make('src')
                    ->label('Путь / URL')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('alt')
                    ->label('Alt')
                    ->searchable(),
                TextColumn::make('width')
                    ->label('Ширина')
                    ->numeric(),
                TextColumn::make('height')
                    ->label('Высота')
                    ->numeric(),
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
            'index' => ManageMedia::route('/'),
        ];
    }
}
