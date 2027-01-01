<?php

declare(strict_types=1);

namespace Modules\Team\Filament\Resources\Workspaces;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Team\Filament\Resources\Workspaces\Pages\ListWorkspaces;
use Modules\Team\Models\Workspace;
use UnitEnum;

/**
 * @extends resource<Workspace>
 */
class WorkspaceResource extends Resource
{
    protected static ?string $model = Workspace::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Access Control';

    protected static ?int $navigationSort = 15;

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
                TextColumn::make('slug')->fontFamily('mono')->searchable(),
                IconColumn::make('is_personal')->label('Personal')->boolean(),
                TextColumn::make('members_count')->counts('members')->label('Members')->numeric(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkspaces::route('/'),
        ];
    }
}
