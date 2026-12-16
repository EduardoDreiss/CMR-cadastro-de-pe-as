<?php

declare(strict_types=1);

use App\Domain\Peca;
use App\Repository\PecaRepository;

/** Peça de teste com valores padrão; o que muda entre os casos vem em $troca. */
function pecaDeTeste(string $codigo, string $nome, int $precoCentavos = 8990): Peca
{
    return new Peca(null, $codigo, $nome, 'Bosch', 'Filtros', 'Gol G5 2008-2013', 'A-01', $precoCentavos, 10, 2);
}

/**
 * O contrato de PecaRepository, escrito uma vez e rodado contra as duas
 * implementações: PdoPecaRepository (SQLite) e PecaRepositoryEmMemoria.
 *
 * $onde entra no prefixo de cada asserção porque um dublê que mente sozinho
 * não prova nada: quando um caso falha, a mensagem diz qual lado quebrou.
 * O contrato é o da interface, não o do SQLite — por isso nada aqui fala de
 * INSERT, lastInsertId ou rowCount.
 */
function contrato(PecaRepository $repositorio, string $onde): int
{
    $casos = 0;

    afirmarIgual([], $repositorio->todos(), "[$onde] a coleção começa vazia");
    $casos++;

    $filtro = $repositorio->criar(new Peca(
        null,
        'FLT-001',
        'Filtro de Óleo',
        'Bosch',
        'Filtros',
        'Gol G5 2008-2013; Fox 2010',
        'A-01',
        8990,
        25,
        5,
    ));

    afirmar("[$onde] criar devolve a peça com o id gravado", $filtro->id() !== null);
    $casos++;
    afirmarIgual(
        ['FLT-001', 'Filtro de Óleo', 'Bosch', 'Filtros', 'Gol G5 2008-2013; Fox 2010', 'A-01', 8990, 25, 5],
        [
            $filtro->codigo(),
            $filtro->nome(),
            $filtro->fabricante(),
            $filtro->categoria(),
            $filtro->aplicacao(),
            $filtro->localizacao(),
            $filtro->precoCentavos(),
            $filtro->quantidade(),
            $filtro->estoqueMinimo(),
        ],
        "[$onde] criar devolve os nove campos inteiros",
    );
    $casos++;

    $lida = $repositorio->buscar((int) $filtro->id());
    afirmar(
        "[$onde] buscar devolve a peça gravada, com o preço em centavos",
        $lida instanceof Peca && $lida->nome() === 'Filtro de Óleo' && $lida->precoCentavos() === 8990,
    );
    $casos++;
    afirmarIgual(null, $repositorio->buscar(99), "[$onde] buscar de id ausente devolve null");
    $casos++;
    afirmarIgual(
        (int) $filtro->id(),
        $repositorio->buscarPorCodigo('FLT-001')?->id(),
        "[$onde] buscarPorCodigo acha pelo código",
    );
    $casos++;
    afirmarIgual(null, $repositorio->buscarPorCodigo('NAO-EXISTE'), "[$onde] buscarPorCodigo de código ausente devolve null");
    $casos++;

    $repositorio->criar(pecaDeTeste('VEL-010', 'Zênite Vela'));
    $repositorio->criar(pecaDeTeste('ABC-020', 'amortecedor'));
    $repositorio->criar(pecaDeTeste('ACE-030', 'Árvore de Manivelas'));

    afirmarIgual(
        ['amortecedor', 'Árvore de Manivelas', 'Filtro de Óleo', 'Zênite Vela'],
        array_map(static fn (Peca $peca): string => $peca->nome(), $repositorio->todos()),
        "[$onde] todos ordena por nome sem acento e sem diferenciar maiúsculas",
    );
    $casos++;
    afirmar("[$onde] todos devolve Peca, não array", $repositorio->todos()[0] instanceof Peca);
    $casos++;

    // Nomes iguais: o desempate é o id (ordem de cadastro).
    $repositorio->criar(pecaDeTeste('EMP-001', 'Pastilha de Freio'));
    $repositorio->criar(pecaDeTeste('EMP-002', 'Pastilha de Freio'));
    $empatadas = array_values(array_filter(
        $repositorio->todos(),
        static fn (Peca $peca): bool => $peca->nome() === 'Pastilha de Freio',
    ));
    afirmarIgual(
        ['EMP-001', 'EMP-002'],
        array_map(static fn (Peca $peca): string => $peca->codigo(), $empatadas),
        "[$onde] nomes iguais saem na ordem do id",
    );
    $casos++;

    $alterada = new Peca((int) $filtro->id(), 'FLT-001', 'Filtro de Ar', 'Mann', 'Filtros', 'Fox 2010', 'B-02', 5000, 7, 1);
    afirmarIgual(true, $repositorio->atualizar($alterada), "[$onde] atualizar de id existente devolve true");
    $casos++;
    $relida = $repositorio->buscar((int) $filtro->id());
    afirmarIgual(
        ['Filtro de Ar', 'Mann', 5000, 7, 1],
        [$relida?->nome(), $relida?->fabricante(), $relida?->precoCentavos(), $relida?->quantidade(), $relida?->estoqueMinimo()],
        "[$onde] e a alteração fica gravada",
    );
    $casos++;

    $totalAntes = count($repositorio->todos());
    afirmarIgual(false, $repositorio->atualizar(
        new Peca(99, 'FAN-001', 'Fantasma', 'X', 'Categoria', 'Nada', 'X-1', 100, 0, 0),
    ), "[$onde] atualizar de id ausente devolve false");
    $casos++;
    afirmarIgual($totalAntes, count($repositorio->todos()), "[$onde] e atualizar de id ausente não cria ninguém");
    $casos++;

    afirmarIgual(true, $repositorio->remover((int) $filtro->id()), "[$onde] remover de id existente devolve true");
    $casos++;
    afirmarIgual(null, $repositorio->buscar((int) $filtro->id()), "[$onde] e a peça some");
    $casos++;
    afirmarIgual(false, $repositorio->remover((int) $filtro->id()), "[$onde] remover repetido devolve false");
    $casos++;

    $erro = capturar(static fn (): Peca => $repositorio->criar(pecaDeTeste('VEL-010', 'Outra Vela')));
    afirmar(
        "[$onde] criar com código repetido recusa em vez de sobrescrever",
        $erro instanceof PDOException,
        'recebi ' . $erro::class,
    );
    $casos++;

    $vela = $repositorio->buscarPorCodigo('VEL-010');
    $erroUpdate = capturar(static fn (): bool => $repositorio->atualizar(
        new Peca((int) $vela?->id(), 'ABC-020', 'Zênite Vela', 'Bosch', 'Velas', 'Gol', 'A-01', 100, 1, 1),
    ));
    afirmar(
        "[$onde] atualizar para o código de outra peça recusa",
        $erroUpdate instanceof PDOException,
        'recebi ' . $erroUpdate::class,
    );
    $casos++;

    return $casos;
}
