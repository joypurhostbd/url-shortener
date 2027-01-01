<?php

declare(strict_types=1);

namespace Modules\Developer\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

final class OpenApiSpecController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $baseUrl = rtrim((string) config('app.url', 'http://localhost'), '/');

        return response()->json([
            'openapi' => '3.1.0',
            'info' => [
                'title' => (string) settings('general.site_name', config('app.name')).' REST API',
                'version' => '1.0.0',
                'description' => 'Versioned REST API authenticated via Laravel Sanctum Bearer tokens.',
            ],
            'servers' => [
                ['url' => $baseUrl.'/api/v1'],
            ],
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'Sanctum Token',
                    ],
                ],
            ],
            'security' => [
                ['bearerAuth' => []],
            ],
            'paths' => [
                '/me' => ['get' => ['summary' => 'Get authenticated account, workspace, and active plan']],
                '/domains' => ['get' => ['summary' => 'List active system and verified custom domains']],
                '/links' => [
                    'get' => ['summary' => 'List short links for current user/workspace'],
                    'post' => ['summary' => 'Create a new short link (supports custom slug, UTMs, password, expiry)'],
                ],
                '/links/{publicId}' => [
                    'get' => ['summary' => 'Retrieve a short link'],
                    'patch' => ['summary' => 'Update a short link'],
                    'delete' => ['summary' => 'Soft-delete a short link'],
                ],
                '/links/{publicId}/stats' => [
                    'get' => ['summary' => 'Retrieve click analytics summary and breakdowns'],
                ],
                '/hooks' => ['get' => ['summary' => 'List registered Zapier / custom webhook subscriptions']],
                '/hooks/subscribe' => ['post' => ['summary' => 'Register a Zapier REST Hook subscription']],
                '/hooks/{publicId}' => ['delete' => ['summary' => 'Unsubscribe a REST Hook']],
            ],
        ]);
    }
}
