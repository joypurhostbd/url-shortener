<?php

declare(strict_types=1);

return [
    'name' => 'Team',

    'session_key' => 'active_workspace_id',
    'invitation_ttl_days' => (int) env('TEAM_INVITATION_TTL_DAYS', 7),
];
