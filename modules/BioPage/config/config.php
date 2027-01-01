<?php

declare(strict_types=1);

return [
    'name' => 'BioPage',

    'avatar_disk' => env('BIO_AVATAR_DISK', 'public'),
    'avatar_directory' => 'bio-avatars',
    'avatar_max_kb' => 2048,
];
