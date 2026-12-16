<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Peca;
use App\Http\PecaPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\PecaService;

/**
 * Camada HTTP: traduz requisição em chamadas de serviço
 * e serviço em resposta JSON.
 */
final class PecaController
{
    public function __construct(private readonly PecaService $service)
    {
    }

    public function index(): Response
    {
        $pecas = array_map(
            static fn (Peca $peca): array => PecaPresenter::toArray($peca),
            $this->service->listar(),
        );

        return Response::json([
            'data' => $pecas,
            'meta' => ['total' => count($pecas)],
        ]);
    }

    public function show(int $id): Response
    {
        return Response::json(['data' => PecaPresenter::toArray($this->service->buscar($id))]);
    }

    public function store(Request $request): Response
    {
        $peca = $this->service->criar($request->json());

        return Response::json(
            ['data' => PecaPresenter::toArray($peca)],
            201,
            ['Location' => '/pecas/' . $peca->id()],
        );
    }

    public function update(Request $request, int $id): Response
    {
        return Response::json(['data' => PecaPresenter::toArray($this->service->atualizar($id, $request->json()))]);
    }

    public function destroy(int $id): Response
    {
        $this->service->remover($id);

        return Response::noContent();
    }
}
