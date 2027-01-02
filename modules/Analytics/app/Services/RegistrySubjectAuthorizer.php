<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use App\Models\User;
use Closure;
use Modules\Analytics\Contracts\SubjectAuthorizer;
use Modules\Analytics\Enums\AnalyticsSubjectType;

final class RegistrySubjectAuthorizer implements SubjectAuthorizer
{
    /**
     * @var array<string, Closure(User, int): bool>
     */
    private array $authorizers = [];

    public function register(AnalyticsSubjectType $type, Closure $authorizer): void
    {
        $this->authorizers[$type->value] = $authorizer;
    }

    public function canView(User $user, AnalyticsSubjectType $type, int $subjectId): bool
    {
        $callback = $this->authorizers[$type->value] ?? null;

        if ($callback === null) {
            return false;
        }

        return $callback($user, $subjectId);
    }
}
