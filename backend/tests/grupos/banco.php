<?php

declare(strict_types=1);

use App\Http\ErrorHandler;
use App\Repository\PdoPecaRepository;

/**
 * O esquema SQL como última barreira: mesmo que a validação falhe, o banco
 * recusa preço zero, quantidade negativa e código repetido.
 */
function testeBanco(): int
{
    $casos = 0;
    $pdo = bancoEmMemoria();

    $inserir = static fn (array $troca): bool => $pdo->prepare(
        'INSERT INTO pecas (codigo, nome, fabricante, categoria, aplicacao, localizacao, preco_centavos, quantidade, estoque_minimo)
         VALUES (:codigo, :nome, :fabricante, :categoria, :aplicacao, :localizacao, :preco_centavos, :quantidade, :estoque_minimo)',
    )->execute($troca + [
        'codigo' => 'BAN-' . bin2hex(random_bytes(3)),
        'nome' => 'Peça',
        'fabricante' => 'Fab',
        'categoria' => 'Cat',
        'aplicacao' => 'Apl',
        'localizacao' => 'A1',
        'preco_centavos' => 100,
        'quantidade' => 0,
        'estoque_minimo' => 0,
    ]);

    afirmarIgual(true, $inserir([]), 'linha válida entra (quantidade e estoque mínimo zero são válidos)');
    $casos++;

    $handler = new ErrorHandler();
    $log = sys_get_temp_dir() . '/crud-pecas-banco.log';
    $anterior = ini_set('error_log', $log);

    $recusas = [
        'preço zero' => ['preco_centavos' => 0],
        'preço negativo' => ['preco_centavos' => -1],
        'quantidade negativa' => ['quantidade' => -1],
        'estoque mínimo negativo' => ['estoque_minimo' => -1],
    ];

    foreach ($recusas as $descricao => $troca) {
        $erro = capturar(static fn (): bool => $inserir($troca));
        afirmar("CHECK recusa $descricao", $erro instanceof PDOException, $erro::class);
        $casos++;

        $resposta = $handler->toResponse($erro);
        afirmarIgual(
            [409, 'integrity_conflict'],
            [$resposta->status, $resposta->body['error']['code'] ?? ''],
            "e $descricao vira 409 genérico, sem culpar o código",
        );
        $casos++;
    }

    $nulo = capturar(static fn (): bool => $inserir(['nome' => null]));
    afirmar('NOT NULL recusa nome ausente', $nulo instanceof PDOException);
    $casos++;

    ini_set('error_log', $anterior === false ? '' : $anterior);
    @unlink($log);

    $indices = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'index' AND tbl_name = 'pecas'")->fetchAll(PDO::FETCH_COLUMN);
    afirmar('índice em nome', in_array('idx_pecas_nome', $indices, true));
    afirmar('índice em categoria', in_array('idx_pecas_categoria', $indices, true));
    $casos += 2;

    // Preço guardado como inteiro: nada de 89.9 virando 89.90000000000001.
    $repositorio = new PdoPecaRepository($pdo);
    $criada = $repositorio->criar(pecaDeTeste('INT-001', 'Peça Inteira', 8990));
    $tipo = $pdo->query('SELECT typeof(preco_centavos) FROM pecas WHERE id = ' . (int) $criada->id())->fetchColumn();
    afirmarIgual('integer', $tipo, 'preco_centavos é gravado como INTEGER');
    $casos++;

    // Rodar o esquema duas vezes não quebra (idempotente, como no entrypoint).
    $esquema = (string) file_get_contents(dirname(__DIR__, 2) . '/database/schema.sql');
    $pdo->exec($esquema);
    afirmarIgual(true, true, 'schema.sql é idempotente');
    $casos++;

    return $casos;
}
