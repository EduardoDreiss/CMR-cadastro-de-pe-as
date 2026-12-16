<?php

declare(strict_types=1);

namespace App;

use App\Controller\PecaController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

/**
 * Tabela de rotas da API.
 * Separada do Bootstrap para que um novo endpoint não exija
 * editar a composição de dependências.
 *
 * O controller entra como fábrica (callable): só é construído quando uma rota
 * de /pecas casa. /health e caminhos inexistentes não abrem conexão com o
 * banco.
 */
final class Routes
{
    /**
     * @param callable(): PecaController $controller
     */
    public static function register(Router $router, callable $controller): void
    {
        $router->get('/health', static fn (): Response => Response::json(['status' => 'ok']));

        $router->get('/pecas', static fn (): Response => $controller()->index());
        $router->post('/pecas', static fn (Request $request): Response => $controller()->store($request));

        $router->get(
            '/pecas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->show((int) $params['id']),
        );
        $router->put(
            '/pecas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->update($request, (int) $params['id']),
        );
        $router->delete(
            '/pecas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->destroy((int) $params['id']),
        );
    }
}
