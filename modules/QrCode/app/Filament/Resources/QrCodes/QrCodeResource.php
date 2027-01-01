<?php

declare(strict_types=1);

namespace Modules\QrCode\Filament\Resources\QrCodes;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\QrCode\Enums\QrType;
use Modules\QrCode\Filament\Resources\QrCodes\Pages\ListQrCodes;
use Modules\QrCode\Models\QrCode;
use UnitEnum;

/**
 * @extends resource<QrCode>
 */
class QrCodeResource extends Resource
{
    protected static ?string $model = QrCode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'Shortener';

    protected static ?int $navigationSort = 25;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('public_id')->label('Public ID')->fontFamily('mono')->copyable()->searchable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(static fn (QrType $state): string => $state->label()),
                IconColumn::make('is_dynamic')->label('Dynamic')->boolean(),
                IconColumn::make('is_public')->label('Public')->boolean(),
                TextColumn::make('scans_count')->label('Scans')->numeric()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQrCodes::route('/'),
        ];
    }
}
