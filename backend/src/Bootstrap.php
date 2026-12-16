<?php

declare(strict_types=1);

namespace App;

use App\Config\Config;
use App\Controller\PecaController;
use App\Database\Connection;
use App\Domain\PecaValidator;
use App\Http\Cors;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repository\PdoPecaRepository;
use App\Service\PecaService;
use Throwable;

/**
 * Composition root: monta as dependências e orquestra o ciclo
 * requisição → roteamento → resposta.
 * Mapeamento de erros e rotas ficam em ErrorHandler e Routes.
 */
final class Bootstrap
{
    public function __construct(private readonly ErrorHandler $errorHandler = new ErrorHandler())
    {
    }

    public function handle(): Response
    {
        $request = Request::fromGlobals();
        $corsHeaders = (new Cors(Config::corsAllowedOrigins()))->headersFor($request);

        try {
            $response = $request->method() === 'OPTIONS'
                ? Response::noContent() // resposta ao preflight do navegador
                : $this->router()->dispatch($request);
        } catch (Throwable $exception) {
            $response = $this->errorHandler->toResponse($exception);
        }

        return $response->withHeaders($corsHeaders);
    }

    private function router(): Router
    {
        $router = new Router();

        // A fábrica adia a criação do controller (e da conexão PDO) até que
        // uma rota de /pecas seja realmente despachada.
        Routes::register(
            $router,
            fn (): PecaController => new PecaController($this->pecaService()),
        );

        return $router;
    }

    private function pecaService(): PecaService
    {
        $pdo = Connection::create(Config::dbPath());

        return new PecaService(new PdoPecaRepository($pdo), new PecaValidator());
    }
}
