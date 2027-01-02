<?php

declare(strict_types=1);

namespace Modules\Analytics\Contracts;

use App\Models\User;
use Closure;
use Modules\Analytics\Enums\AnalyticsSubjectType;

interface SubjectAuthorizer
{
    /**
     * Register a policy-backed authorization callback for an analytics subject type.
     *
     * @param  Closure(User, int): bool  $authorizer
     */
    public function register(AnalyticsSubjectType $type, Closure $authorizer): void;

    /**
     * Determine whether the given user is authorized to view analytics for the subject.
     */
    public function canView(User $user, AnalyticsSubjectType $type, int $subjectId): bool;
}
