<?php

declare(strict_types=1);

/**
 * Casos de CRUD pela API: cada teste cria a própria peça com código inédito e
 * apaga no fim, para que a ordem não importe e o banco possa ter dados.
 */

function testeHealth(): int
{
    $resposta = api('GET', '/health');

    afirmarIgual(200, $resposta['status'], 'health responde 200');
    afirmarIgual(['status' => 'ok'], corpo($resposta), 'e informa que está de pé');

    return 2;
}

function testeLista(): int
{
    $resposta = api('GET', '/pecas');
    $dados = corpo($resposta);

    afirmarIgual(200, $resposta['status'], 'a lista responde 200');
    afirmar('data é uma lista', is_array($dados['data'] ?? null));
    afirmarIgual(count($dados['data']), $dados['meta']['total'] ?? -1, 'meta.total conta a lista');

    return 3;
}

function testeCriar(): int
{
    $dados = peca(['codigo' => ' ' . strtolower(codigoNovo()) . ' ', 'preco' => '89,90']);
    $resposta = api('POST', '/pecas', $dados);
    $criada = corpo($resposta)['data'] ?? [];

    afirmarIgual(201, $resposta['status'], 'criar responde 201');
    afirmarIgual(
        '/pecas/' . ($criada['id'] ?? ''),
        $resposta['cabecalhos']['location'] ?? '',
        'com Location do recurso',
    );
    afirmar('devolve o id inteiro', is_int($criada['id'] ?? null));
    afirmarIgual(strtoupper(trim((string) $dados['codigo'])), $criada['codigo'] ?? '', 'o código volta aparado e em maiúsculas');
    afirmarIgual(89.9, $criada['preco'] ?? null, 'o preço "89,90" volta como número em reais');
    afirmar('preço é número JSON, não texto', is_float($criada['preco'] ?? null));
    afirmarIgual([25, 5], [$criada['quantidade'] ?? null, $criada['estoque_minimo'] ?? null], 'com quantidade e estoque mínimo inteiros');
    afirmarIgual(
        ['id', 'codigo', 'nome', 'fabricante', 'categoria', 'aplicacao', 'localizacao', 'preco', 'quantidade', 'estoque_minimo'],
        array_keys($criada),
        'e os dez campos do contrato, na ordem',
    );

    apagar((int) ($criada['id'] ?? 0));

    return 8;
}

function testeCriarInvalido(): int
{
    $resposta = api('POST', '/pecas', [
        'codigo' => '', 'nome' => '', 'fabricante' => '', 'categoria' => '', 'aplicacao' => '',
        'localizacao' => '', 'preco' => '', 'quantidade' => '', 'estoque_minimo' => '',
    ]);
    $erro = corpo($resposta)['error'] ?? [];

    afirmarIgual(422, $resposta['status'], 'dados inválidos respondem 422');
    afirmarIgual('validation_error', $erro['code'] ?? '', 'com code validation_error');
    afirmarIgual(
        ['codigo', 'nome', 'fabricante', 'categoria', 'aplicacao', 'localizacao', 'preco', 'quantidade', 'estoque_minimo'],
        array_keys($erro['fields'] ?? []),
        'e um erro por campo',
    );

    $vazio = api('POST', '/pecas', []);
    afirmarIgual(422, $vazio['status'], 'corpo {} também responde 422');

    $tiposErrados = api('POST', '/pecas', peca(['preco' => [1], 'quantidade' => 2.5, 'estoque_minimo' => -1, 'nome' => true]));
    $campos = corpo($tiposErrados)['error']['fields'] ?? [];
    afirmarIgual(
        ['nome', 'preco', 'quantidade', 'estoque_minimo'],
        array_keys($campos),
        'tipos errados apontam cada campo',
    );
    afirmarIgual('O preço deve ser um número.', $campos['preco'] ?? '', 'preço com array não diz "obrigatório"');

    return 7;
}

function testeCodigoRepetido(): int
{
    $dados = peca();
    $id = cadastrar($dados);

    // O código repetido em outra caixa também colide: ele é normalizado.
    $repetido = api('POST', '/pecas', peca(['codigo' => strtolower((string) $dados['codigo'])]));
    $campos = corpo($repetido)['error']['fields'] ?? [];

    afirmarIgual(422, $repetido['status'], 'código repetido responde 422');
    afirmarIgual(
        'Já existe uma peça cadastrada com este código.',
        $campos['codigo'] ?? '',
        'com a mensagem no campo codigo',
    );

    $lista = corpo(api('GET', '/pecas'))['data'] ?? [];
    $mesmoCodigo = array_filter($lista, static fn (array $item): bool => ($item['codigo'] ?? '') === $dados['codigo']);
    afirmarIgual(1, count($mesmoCodigo), 'e só existe uma peça com esse código');

    // Atualizar para o código de outra peça também é recusado.
    $outra = cadastrar(peca());
    $roubo = api('PUT', '/pecas/' . $outra, peca(['codigo' => $dados['codigo']]));
    afirmarIgual(422, $roubo['status'], 'atualizar com o código de outra peça responde 422');

    apagar($outra);
    apagar($id);

    return 5;
}

function testeBuscar(): int
{
    $dados = peca();
    $id = cadastrar($dados);

    $encontrada = api('GET', '/pecas/' . $id);
    $ausente = api('GET', '/pecas/999999');

    afirmarIgual(200, $encontrada['status'], 'buscar responde 200');
    afirmarIgual($dados['codigo'], corpo($encontrada)['data']['codigo'] ?? '', 'com a peça certa');
    afirmarIgual(404, $ausente['status'], 'id ausente responde 404');
    afirmarIgual('not_found', corpo($ausente)['error']['code'] ?? '', 'com code not_found');

    apagar($id);

    return 4;
}

function testeAtualizar(): int
{
    $dados = peca();
    $id = cadastrar($dados);

    $alterada = api('PUT', '/pecas/' . $id, peca([
        'nome' => 'Filtro de Ar', 'codigo' => $dados['codigo'], 'preco' => '120.50', 'quantidade' => 0,
    ]));
    $ausente = api('PUT', '/pecas/999999', peca());

    afirmarIgual(200, $alterada['status'], 'atualizar responde 200');
    afirmarIgual('Filtro de Ar', corpo($alterada)['data']['nome'] ?? '', 'devolve o estado novo');

    $relida = corpo(api('GET', '/pecas/' . $id))['data'] ?? [];
    afirmarIgual(['Filtro de Ar', 120.5, 0], [$relida['nome'] ?? '', $relida['preco'] ?? null, $relida['quantidade'] ?? null], 'e a alteração fica gravada');
    afirmarIgual(404, $ausente['status'], 'atualizar id ausente responde 404');

    $invalida = api('PUT', '/pecas/' . $id, peca(['codigo' => $dados['codigo'], 'preco' => 0]));
    afirmarIgual(422, $invalida['status'], 'atualizar com preço zero responde 422');

    apagar($id);

    return 6;
}

function testeRemover(): int
{
    $id = cadastrar(peca());

    $removida = api('DELETE', '/pecas/' . $id);
    $depois = api('GET', '/pecas/' . $id);

    afirmarIgual(204, $removida['status'], 'remover responde 204');
    afirmarIgual('', $removida['corpo'], 'sem corpo');
    afirmarIgual(404, $depois['status'], 'e a peça some');
    afirmarIgual(404, api('DELETE', '/pecas/' . $id)['status'], 'remover de novo responde 404');

    return 4;
}

function testePrecoLimites(): int
{
    $casos = 0;
    $aceitos = [
        ['0.01', 0.01], [0.01, 0.01], ['0,01', 0.01], [89.9, 89.9], ['89,90', 89.9],
        [100, 100.0], ['999999.99', 999999.99], [999999.99, 999999.99],
    ];

    foreach ($aceitos as [$enviado, $esperado]) {
        $resposta = api('POST', '/pecas', peca(['preco' => $enviado]));
        $dado = corpo($resposta)['data'] ?? [];
        afirmarIgual(201, $resposta['status'], 'preço ' . json_encode($enviado) . ' é aceito');
        // 100.0 viaja como 100 no JSON (sem JSON_PRESERVE_ZERO_FRACTION); para o JavaScript é o mesmo número.
        afirmarIgual($esperado, (float) ($dado['preco'] ?? -1), 'e volta como ' . $esperado);
        apagar((int) ($dado['id'] ?? 0));
        $casos += 2;
    }

    foreach ([0, '0', '0,00', -5, '-1,50', 1000000, '1000000', 'abc', '12,3,4', '1e3', null, '', true, 89.999, '89,999'] as $recusado) {
        $resposta = api('POST', '/pecas', peca(['preco' => $recusado]));
        afirmarIgual(422, $resposta['status'], 'preço ' . json_encode($recusado) . ' é recusado');
        afirmar(
            'com o erro no campo preco',
            isset(corpo($resposta)['error']['fields']['preco']),
        );
        $casos += 2;
    }

    return $casos;
}
