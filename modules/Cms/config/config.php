<?php

declare(strict_types=1);

return [
    'name' => 'Cms',
    'posts_per_page' => (int) env('CMS_POSTS_PER_PAGE', 12),
];
