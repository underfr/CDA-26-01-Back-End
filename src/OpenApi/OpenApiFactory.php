<?php

namespace App\OpenApi;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\Model\Response;
use ApiPlatform\OpenApi\OpenApi;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

/**
 * Adds what every operation shares to the OpenAPI documentation (DOC-1):
 * the 401 response, and no token required on POST /api/login.
 *
 * Runs after the JWT bundle's decorator (lower priority), which adds the /api/login path.
 */
#[AsDecorator(decorates: 'api_platform.openapi.factory', priority: -10)]
final class OpenApiFactory implements OpenApiFactoryInterface
{
    private const LOGIN_PATH = '/api/login';

    public function __construct(
        #[AutowireDecorated] private readonly OpenApiFactoryInterface $decorated,
    ) {
    }

    public function __invoke(array $context = []): OpenApi
    {
        $openApi = ($this->decorated)($context);
        $paths = $openApi->getPaths();

        foreach ($paths->getPaths() as $path => $pathItem) {
            $isLogin = self::LOGIN_PATH === $path;
            $unauthorized = new Response($isLogin
                ? 'Invalid credentials, or deactivated account'
                : 'Missing, invalid or expired JWT token');

            foreach (PathItem::$methods as $method) {
                $operation = $pathItem->{'get'.ucfirst(strtolower($method))}();
                if (null === $operation) {
                    continue;
                }

                $operation = $operation->withResponse(401, $unauthorized);
                if ($isLogin) {
                    $operation = $operation->withSecurity([]); // the only route that needs no token
                }
                $pathItem = $pathItem->{'with'.ucfirst(strtolower($method))}($operation);
            }

            $paths->addPath($path, $pathItem);
        }

        return $openApi;
    }
}
