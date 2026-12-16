<?php

declare(strict_types=1);

use App\Domain\PecaValidator;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\PecaRepository;
use App\Service\PecaService;

/**
 * O serviço testado com o dublê de repositório: regra de negócio sem banco.
 * @return array{0: PecaRepository, 1: PecaService}
 */
function servicoDeTeste(): array
{
    $repositorio = new PecaRepositoryEmMemoria();

    return [$repositorio, new PecaService($repositorio, new PecaValidator())];
}

function testeServico(): int
{
    $casos = 0;
    [$repositorio, $servico] = servicoDeTeste();

    afirmarIgual([], $servico->listar(), 'lista vazia quando não há nada');
    $casos++;

    $filtro = $servico->criar(dadosValidos(['codigo' => ' flt-001 ', 'preco' => '89,90']));
    afirmarIgual(
        [1, 'FLT-001', 'Filtro de Óleo', 8990],
        [$filtro->id(), $filtro->codigo(), $filtro->nome(), $filtro->precoCentavos()],
        'criar grava e devolve a peça com id, código em maiúsculas e preço em centavos',
    );
    $casos++;
    afirmarIgual(1, count($servico->listar()), 'e a peça passa a aparecer na lista');
    $casos++;

    $duplicada = capturar(static fn () => $servico->criar(dadosValidos(['nome' => 'Outra Peça'])));
    afirmar('código repetido vira ValidationException', $duplicada instanceof ValidationException);
    $casos++;
    afirmarIgual(
        ['codigo' => 'Já existe uma peça cadastrada com este código.'],
        $duplicada instanceof ValidationException ? $duplicada->fields() : [],
        'com a mensagem no campo codigo',
    );
    $casos++;
    afirmarIgual(
        PecaService::MENSAGEM_CODIGO_DUPLICADO,
        'Já existe uma peça cadastrada com este código.',
        'e a constante guarda a frase do contrato',
    );
    $casos++;
    afirmarIgual(1, count($servico->listar()), 'e nada é gravado na tentativa repetida');
    $casos++;

    // Código repetido em outra caixa: a normalização acontece antes da checagem.
    $outraCaixa = capturar(static fn () => $servico->criar(dadosValidos(['codigo' => 'flt-001'])));
    afirmar('código repetido em minúsculas também é recusado', $outraCaixa instanceof ValidationException);
    $casos++;

    // O código repetido é um erro do campo codigo; os outros campos errados não
    // escondem esse erro nem são escondidos por ele.
    $doisProblemas = capturar(static fn () => $servico->criar(
        dadosValidos(['nome' => '', 'localizacao' => 'A']),
    ));
    afirmarIgual(
        ['nome', 'localizacao', 'codigo'],
        $doisProblemas instanceof ValidationException ? array_keys($doisProblemas->fields()) : [],
        'código repetido e campos inválidos chegam juntos, nos três campos',
    );
    $casos++;

    $invalida = capturar(static fn () => $servico->criar([]));
    afirmar('dados vazios viram ValidationException', $invalida instanceof ValidationException);
    $casos++;
    afirmarIgual(
        ['codigo', 'nome', 'fabricante', 'categoria', 'aplicacao', 'localizacao', 'preco', 'quantidade', 'estoque_minimo'],
        $invalida instanceof ValidationException ? array_keys($invalida->fields()) : [],
        'com um erro por campo',
    );
    $casos++;

    afirmarIgual('Filtro de Óleo', $servico->buscar(1)->nome(), 'buscar devolve a peça pelo id');
    $casos++;
    $ausente = capturar(static fn () => $servico->buscar(99));
    afirmar('buscar id ausente vira NotFoundException', $ausente instanceof NotFoundException);
    afirmarIgual('Peça não encontrada.', $ausente->getMessage(), 'com a mensagem em português');
    $casos += 2;

    $antesDaValidacao = capturar(static fn () => $servico->atualizar(99, ['nome' => '']));
    afirmar(
        'atualizar id ausente responde 404 antes de reclamar dos campos',
        $antesDaValidacao instanceof NotFoundException,
    );
    $casos++;

    $alterada = $servico->atualizar(1, dadosValidos(['nome' => 'Filtro de Ar', 'quantidade' => 0]));
    afirmarIgual('Filtro de Ar', $alterada->nome(), 'atualizar devolve a peça com o nome novo');
    $casos++;
    afirmarIgual(
        ['Filtro de Ar', 'FLT-001', 0],
        [$repositorio->buscar(1)?->nome(), $repositorio->buscar(1)?->codigo(), $repositorio->buscar(1)?->quantidade()],
        'e o mesmo código com dados novos é gravado no repositório (quantidade zero é válida)',
    );
    $casos++;

    $vela = $servico->criar(dadosValidos(['nome' => 'Vela', 'codigo' => 'VEL-010']));
    $roubo = capturar(static fn () => $servico->atualizar(
        (int) $vela->id(),
        dadosValidos(['nome' => 'Vela', 'codigo' => 'FLT-001']),
    ));
    afirmar(
        'atualizar com o código de outra peça é recusado no campo codigo',
        $roubo instanceof ValidationException && isset($roubo->fields()['codigo']),
    );
    $casos++;
    afirmarIgual(
        'VEL-010',
        $repositorio->buscar((int) $vela->id())?->codigo() ?? '',
        'e o código da peça continua o original',
    );
    $casos++;

    $removerAusente = capturar(static fn () => $servico->remover(99));
    afirmar('remover id ausente vira NotFoundException', $removerAusente instanceof NotFoundException);
    $casos++;
    $servico->remover(1);
    afirmarIgual(1, count($servico->listar()), 'remover tira a peça da coleção');
    $casos++;

    // Ordenação: sem acento e sem caixa, vinda do repositório.
    $servico->criar(dadosValidos(['codigo' => 'ZZZ-1', 'nome' => 'Zênite']));
    $servico->criar(dadosValidos(['codigo' => 'AAA-1', 'nome' => 'Árvore']));
    afirmarIgual(
        ['Árvore', 'Vela', 'Zênite'],
        array_map(static fn ($peca): string => $peca->nome(), $servico->listar()),
        'a listagem sai ordenada por nome, ignorando acento',
    );
    $casos++;

    return $casos;
}
