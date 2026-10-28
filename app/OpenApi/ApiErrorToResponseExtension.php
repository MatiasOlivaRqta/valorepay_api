<?php

declare(strict_types=1);

namespace App\OpenApi;

use App\Http\ErrorMap;
use Dedoc\Scramble\Extensions\ExceptionToResponseExtension;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types as OpenApiTypes;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Validation\ValidationException;

final class ApiErrorToResponseExtension extends ExceptionToResponseExtension
{
    public function shouldHandle(Type $type): bool
    {
        return $type instanceof ObjectType && ErrorMap::find($type->name) !== null;
    }

    public function toResponse(Type $type): ?Response
    {
        if (! $type instanceof ObjectType || ($error = ErrorMap::find($type->name)) === null) {
            return null;
        }

        $body = (new OpenApiTypes\ObjectType)
            ->addProperty('message', new OpenApiTypes\StringType)
            ->addProperty('data', new OpenApiTypes\NullType)
            ->addProperty('code', (new OpenApiTypes\StringType)->enum([$error['code']->value]))
            ->setRequired(['message', 'data', 'code']);

        if ($type->isInstanceOf(ValidationException::class)) {
            $body->addProperty(
                'errors',
                (new OpenApiTypes\ObjectType)->additionalProperties(
                    (new OpenApiTypes\ArrayType)->setItems(new OpenApiTypes\StringType),
                ),
            )->setRequired(['message', 'data', 'code', 'errors']);
        }

        return Response::make($error['status'])
            ->setDescription($error['message'])
            ->setContent('application/json', Schema::fromType($body));
    }
}
