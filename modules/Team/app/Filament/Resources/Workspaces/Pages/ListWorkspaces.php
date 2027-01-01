<?php

declare(strict_types=1);

namespace Modules\Team\Filament\Resources\Workspaces\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Team\Filament\Resources\Workspaces\WorkspaceResource;

class ListWorkspaces extends ListRecords
{
    protected static string $resource = WorkspaceResource::class;
}
