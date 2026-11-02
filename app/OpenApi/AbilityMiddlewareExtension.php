<?php

declare(strict_types=1);

namespace App\OpenApi;

use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\RouteInfo;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Support\Str;
use Laravel\Sanctum\Exceptions\MissingAbilityException;

final class AbilityMiddlewareExtension extends OperationExtension
{
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        if (! $methodType = $routeInfo->getActionType()) {
            return;
        }

        if (! collect($routeInfo->route->gatherMiddleware())->contains(
            fn ($middleware) => is_string($middleware) && Str::startsWith($middleware, ['abilities:', 'ability:']),
        )) {
            return;
        }

        if (collect($methodType->exceptions)->contains(fn (Type $exception) => $exception->isInstanceOf(MissingAbilityException::class))) {
            return;
        }

        $methodType->exceptions = [
            ...$methodType->exceptions,
            new ObjectType(MissingAbilityException::class),
        ];
    }
}
