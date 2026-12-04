<?php

namespace App\Filament\Resources\Faqs;

use UnitEnum;
use App\Filament\Resources\Faqs\Pages\ManageFaqs;
use App\Models\Faq;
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

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'FAQ';

    protected static ?string $modelLabel = 'вопрос';

    protected static ?string $pluralModelLabel = 'FAQ';

    protected static ?int $navigationSort = 8;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('scope')
                    ->label('Раздел')
                    ->options([
                        'it' => 'IT-услуги',
                        'tutoring' => 'Наставничество',
                        'all' => 'Общий',
                    ])
                    ->required(),
                TextInput::make('sort_order')
                    ->label('Порядок')
                    ->numeric()
                    ->default(0),
                TextInput::make('q')
                    ->label('Вопрос')
                    ->required()
                    ->maxLength(300)
                    ->columnSpanFull(),
                Textarea::make('a')
                    ->label('Ответ')
                    ->required()
                    ->rows(4)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('scope')
                    ->label('Раздел')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'it' => 'IT',
                        'tutoring' => 'Наставничество',
                        'all' => 'Общий',
                        default => $state,
                    }),
                TextColumn::make('q')
                    ->label('Вопрос')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('scope')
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
            'index' => ManageFaqs::route('/'),
        ];
    }
}
