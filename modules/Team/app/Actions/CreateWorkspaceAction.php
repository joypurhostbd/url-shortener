<?php

declare(strict_types=1);

namespace Modules\Team\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Team\Enums\WorkspaceRole;
use Modules\Team\Models\Workspace;
use Modules\Team\Models\WorkspaceMember;

final class CreateWorkspaceAction
{
    public function execute(User $owner, string $name): Workspace
    {
        $trimmed = trim($name);

        if ($trimmed === '') {
            throw ValidationException::withMessages(['name' => 'Workspace name is required.']);
        }

        return DB::transaction(static function () use ($owner, $trimmed): Workspace {
            $slug = (Str::slug($trimmed) ?: 'team').'-'.strtolower(Str::random(6));

            $workspace = Workspace::query()->create([
                'owner_user_id' => $owner->id,
                'name' => $trimmed,
                'slug' => $slug,
                'is_personal' => false,
            ]);

            WorkspaceMember::query()->create([
                'workspace_id' => $workspace->id,
                'user_id' => $owner->id,
                'role' => WorkspaceRole::Owner,
            ]);

            return $workspace;
        });
    }
}
