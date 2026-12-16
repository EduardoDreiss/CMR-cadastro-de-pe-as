<?php

declare(strict_types=1);

use App\Domain\PecaValidator;
use App\Domain\ValidationResult;

/**
 * @param array<string, mixed> $troca
 * @return array<string, mixed>
 */
function dadosValidos(array $troca = []): array
{
    return $troca + [
        'codigo' => 'FLT-001',
        'nome' => 'Filtro de Óleo',
        'fabricante' => 'Bosch',
        'categoria' => 'Filtros',
        'aplicacao' => 'Gol G5 2008-2013; Fox 2010',
        'localizacao' => 'A-01',
        'preco' => 89.9,
        'quantidade' => 25,
        'estoque_minimo' => 5,
    ];
}

function testeValidacao(): int
{
    $casos = 0;
    $validador = new PecaValidator();

    $resultado = $validador->validar(dadosValidos());
    afirmarIgual(true, $resultado->valido(), 'aceita os nove campos válidos');
    $casos++;
    afirmarIgual([], $resultado->erros(), 'sem erro quando aceita');
    $casos++;
    afirmarIgual(
        ['codigo' => 'FLT-001', 'preco_centavos' => 8990, 'quantidade' => 25, 'estoque_minimo' => 5],
        array_intersect_key($resultado->dados(), array_flip(['codigo', 'preco_centavos', 'quantidade', 'estoque_minimo'])),
        'normaliza preço em centavos e mantém os inteiros',
    );
    $casos++;

    // Normalização de código: aparar e maiúsculas.
    $codigo = $validador->validar(dadosValidos(['codigo' => '  flt-001.a_2 ']));
    afirmarIgual('FLT-001.A_2', $codigo->dados()['codigo'], 'código é aparado e vai para maiúsculas');
    $casos++;
    afirmarIgual(true, $codigo->valido(), 'e continua válido');
    $casos++;

    $espacos = $validador->validar(dadosValidos([
        'nome' => '  Filtro   de   Óleo  ',
        'aplicacao' => " Gol  G5;\tFox ",
        'localizacao' => '  A   01 ',
    ]));
    afirmarIgual(
        ['Filtro de Óleo', 'Gol G5; Fox', 'A 01'],
        [$espacos->dados()['nome'], $espacos->dados()['aplicacao'], $espacos->dados()['localizacao']],
        'colapsa espaços repetidos',
    );
    $casos++;

    // Limites de tamanho: mínimo e máximo aceitos, um a menos/mais recusados.
    $limites = [
        'codigo' => [3, 20, static fn (int $n): string => str_repeat('A', $n)],
        'nome' => [3, 100, static fn (int $n): string => str_repeat('a', $n)],
        'fabricante' => [2, 60, static fn (int $n): string => str_repeat('a', $n)],
        'categoria' => [3, 40, static fn (int $n): string => str_repeat('a', $n)],
        'aplicacao' => [3, 120, static fn (int $n): string => str_repeat('a', $n)],
        'localizacao' => [2, 20, static fn (int $n): string => str_repeat('A', $n)],
    ];

    foreach ($limites as $campo => [$minimo, $maximo, $gerar]) {
        foreach ([$minimo, $maximo] as $tamanho) {
            $erros = $validador->validar(dadosValidos([$campo => $gerar($tamanho)]))->erros();
            afirmarIgual([], $erros, "$campo aceita $tamanho caracteres");
            $casos++;
        }

        $curto = $validador->validar(dadosValidos([$campo => $gerar($minimo - 1)]))->erros();
        afirmar("$campo recusa " . ($minimo - 1) . ' caracteres', isset($curto[$campo]), json_encode($curto) ?: '');
        $casos++;

        $longo = $validador->validar(dadosValidos([$campo => $gerar($maximo + 1)]))->erros();
        afirmar("$campo recusa " . ($maximo + 1) . ' caracteres', isset($longo[$campo]), json_encode($longo) ?: '');
        afirmarContem("no máximo $maximo caracteres", $longo[$campo] ?? '', "$campo explica o limite máximo");
        $casos += 2;
    }

    // O tamanho conta caracteres, não bytes: 100 "ç" cabem no nome.
    afirmarIgual(
        [],
        $validador->validar(dadosValidos(['nome' => str_repeat('ç', 100)]))->erros(),
        'o limite conta caracteres (UTF-8), não bytes',
    );
    $casos++;

    $recusas = [
        'código vazio' => [['codigo' => ''], 'O código é obrigatório.'],
        'código curto' => [['codigo' => 'AB'], 'O código deve ter no mínimo 3 caracteres.'],
        'código longo' => [['codigo' => str_repeat('A', 21)], 'O código deve ter no máximo 20 caracteres.'],
        'código com espaço' => [['codigo' => 'AB 123'], 'O código contém caracteres inválidos.'],
        'código com símbolo' => [['codigo' => 'AB#123'], 'O código contém caracteres inválidos.'],
        'código com acento' => [['codigo' => 'AÇO-01'], 'O código contém caracteres inválidos.'],
        'código só pontuação' => [['codigo' => '----'], 'O código contém caracteres inválidos.'],
        'código ı turco' => [['codigo' => 'ııı'], 'O código contém caracteres inválidos.'],
        'nome vazio' => [['nome' => ''], 'O nome é obrigatório.'],
        'nome só espaços' => [['nome' => '    '], 'O nome é obrigatório.'],
        'nome curto' => [['nome' => 'Jo'], 'O nome deve ter no mínimo 3 caracteres.'],
        'nome longo demais' => [['nome' => str_repeat('a', 101)], 'O nome deve ter no máximo 100 caracteres.'],
        'nome começando com símbolo' => [['nome' => '-Filtro'], 'O nome contém caracteres inválidos.'],
        'nome com ponto e vírgula' => [['nome' => 'Filtro; Ar'], 'O nome contém caracteres inválidos.'],
        'nome com asterisco' => [['nome' => 'Filtro*'], 'O nome contém caracteres inválidos.'],
        'nome com tag' => [['nome' => '<b>Filtro</b>'], 'O nome contém caracteres inválidos.'],
        'nome com controle' => [['nome' => "Filtro\x07Ar"], 'O nome contém caracteres inválidos.'],
        'fabricante vazio' => [['fabricante' => ''], 'O fabricante é obrigatório.'],
        'fabricante curto' => [['fabricante' => 'B'], 'O fabricante deve ter no mínimo 2 caracteres.'],
        'fabricante longo' => [['fabricante' => str_repeat('b', 61)], 'O fabricante deve ter no máximo 60 caracteres.'],
        'categoria vazia' => [['categoria' => ''], 'A categoria é obrigatória.'],
        'categoria curta' => [['categoria' => 'Ar'], 'A categoria deve ter no mínimo 3 caracteres.'],
        'categoria com símbolo' => [['categoria' => 'Filtros@'], 'A categoria contém caracteres inválidos.'],
        'aplicação vazia' => [['aplicacao' => ''], 'A aplicação é obrigatória.'],
        'aplicação com símbolo' => [['aplicacao' => 'Gol #1'], 'A aplicação contém caracteres inválidos.'],
        'localização vazia' => [['localizacao' => ''], 'A localização é obrigatória.'],
        'localização curta' => [['localizacao' => 'A'], 'A localização deve ter no mínimo 2 caracteres.'],
        'localização com símbolo' => [['localizacao' => 'A/01'], 'A localização contém caracteres inválidos.'],
        'localização com acento' => [['localizacao' => 'Pç-01'], 'A localização contém caracteres inválidos.'],
        'localização só pontuação' => [['localizacao' => '..'], 'A localização contém caracteres inválidos.'],
        'preço ausente' => [['preco' => null], 'O preço é obrigatório.'],
        'preço vazio' => [['preco' => ''], 'O preço é obrigatório.'],
        'preço texto' => [['preco' => 'abc'], 'O preço deve ser um número.'],
        'preço com milhar' => [['preco' => '1.234,56'], 'O preço deve ser um número.'],
        'preço notação científica' => [['preco' => '1e3'], 'O preço deve ser um número.'],
        'preço array' => [['preco' => [10]], 'O preço deve ser um número.'],
        'preço bool' => [['preco' => true], 'O preço deve ser um número.'],
        'preço zero' => [['preco' => 0], 'O preço deve ser maior que zero.'],
        'preço zero texto' => [['preco' => '0,00'], 'O preço deve ser maior que zero.'],
        'preço negativo' => [['preco' => -10.5], 'O preço deve ser maior que zero.'],
        'preço negativo texto' => [['preco' => '-10,50'], 'O preço deve ser maior que zero.'],
        'preço acima do teto' => [['preco' => 1000000], 'O preço deve ser no máximo 999999,99.'],
        'preço acima do teto texto' => [['preco' => '1000000,00'], 'O preço deve ser no máximo 999999,99.'],
        'preço um centavo acima' => [['preco' => '999999,999'], 'O preço deve ser no máximo 999999,99.'],
        'preço com três casas' => [['preco' => '89,999'], 'O preço deve ter no máximo 2 casas decimais.'],
        'preço float com três casas' => [['preco' => 89.999], 'O preço deve ter no máximo 2 casas decimais.'],
        'preço abaixo de um centavo' => [['preco' => 0.001], 'O preço deve ter no máximo 2 casas decimais.'],
        'quantidade ausente' => [['quantidade' => null], 'A quantidade é obrigatória.'],
        'quantidade vazia' => [['quantidade' => ''], 'A quantidade é obrigatória.'],
        'quantidade fracionária' => [['quantidade' => 2.5], 'A quantidade deve ser um número inteiro.'],
        'quantidade fracionária texto' => [['quantidade' => '2,5'], 'A quantidade deve ser um número inteiro.'],
        'quantidade com letras' => [['quantidade' => '12a'], 'A quantidade deve ser um número inteiro.'],
        'quantidade array' => [['quantidade' => [1]], 'A quantidade deve ser um número inteiro.'],
        'quantidade bool' => [['quantidade' => false], 'A quantidade deve ser um número inteiro.'],
        'quantidade negativa' => [['quantidade' => -1], 'A quantidade não pode ser negativa.'],
        'quantidade negativa texto' => [['quantidade' => '-3'], 'A quantidade não pode ser negativa.'],
        'quantidade acima do teto' => [['quantidade' => 1000000], 'A quantidade deve ser no máximo 999999.'],
        'quantidade gigante' => [['quantidade' => '99999999999999999999999'], 'A quantidade deve ser no máximo 999999.'],
        'estoque mínimo ausente' => [['estoque_minimo' => null], 'O estoque mínimo é obrigatório.'],
        'estoque mínimo fracionário' => [['estoque_minimo' => 0.5], 'O estoque mínimo deve ser um número inteiro.'],
        'estoque mínimo negativo' => [['estoque_minimo' => -1], 'O estoque mínimo não pode ser negativo.'],
        'estoque mínimo acima do teto' => [['estoque_minimo' => 1000000], 'O estoque mínimo deve ser no máximo 999999.'],
    ];

    foreach ($recusas as $descricao => [$troca, $mensagem]) {
        $erros = $validador->validar(dadosValidos($troca))->erros();
        afirmarIgual([$mensagem], array_values($erros), "recusa $descricao com a mensagem certa");
        $casos++;
    }

    $tipoTexto = $validador->validar(dadosValidos(['nome' => ['Filtro'], 'categoria' => true]));
    afirmarIgual(
        ['nome' => 'O nome deve ser um texto.', 'categoria' => 'A categoria deve ser um texto.'],
        $tipoTexto->erros(),
        'campo de texto com array ou bool pede texto, não "obrigatório"',
    );
    $casos++;

    // Aceitações: caracteres permitidos e formatos numéricos.
    $aceitas = [
        'nome com acentos e símbolos' => ['nome' => "Kit Embreagem 1.6 (16V) 3/4\" D'Ávila + 50% - Ç"],
        'nome com apóstrofo tipográfico' => ['nome' => 'D’Ávila Peças'],
        'nome em NFD' => ['nome' => "Co\u{0302}mbio"],
        'nome começando com dígito' => ['nome' => '5W30 Óleo Sintético'],
        'aplicação com dois pontos' => ['aplicacao' => 'Gol: G5 2008-2013; Fox 2010'],
        'código só com dígitos' => ['codigo' => '123456'],
        'código com pontuação permitida' => ['codigo' => 'A.B_C-1'],
        'localização com espaço' => ['localizacao' => 'Prat 02'],
        'preço texto com ponto' => ['preco' => '89.90'],
        'preço texto com vírgula' => ['preco' => '89,9'],
        'preço inteiro' => ['preco' => 90],
        'preço texto inteiro' => ['preco' => '90'],
        'preço mínimo' => ['preco' => 0.01],
        'preço máximo' => ['preco' => 999999.99],
        'preço máximo texto' => ['preco' => '999999,99'],
        'quantidade zero' => ['quantidade' => 0],
        'quantidade máxima' => ['quantidade' => 999999],
        'quantidade texto' => ['quantidade' => '12'],
        'quantidade float inteiro' => ['quantidade' => 12.0],
        'estoque mínimo zero' => ['estoque_minimo' => 0],
        'estoque mínimo máximo' => ['estoque_minimo' => '999999'],
    ];

    foreach ($aceitas as $descricao => $troca) {
        $erros = $validador->validar(dadosValidos($troca))->erros();
        afirmarIgual([], $erros, "aceita $descricao");
        $casos++;
    }

    // Conversão para centavos sem erro de ponto flutuante (texto e número JSON).
    $centavos = [
        ['0.07', 7], [0.07, 7], [0.29, 29], [1.15, 115], [19.99, 1999], [89.9, 8990],
        ['89,90', 8990], ['89.9', 8990], ['0,05', 5], ['12', 1200], [12, 1200],
        ['999999,99', 99999999], ['0007,50', 750], [4.35, 435], [8.2, 820],
    ];

    foreach ($centavos as [$entrada, $esperado]) {
        $resultado = $validador->validar(dadosValidos(['preco' => $entrada]));
        afirmarIgual([], $resultado->erros(), 'preço ' . var_export($entrada, true) . ' é aceito');
        afirmarIgual($esperado, $resultado->dados()['preco_centavos'], 'preço ' . var_export($entrada, true) . " vira $esperado centavos");
        $casos += 2;
    }

    $tudoErrado = $validador->validar([]);
    afirmarIgual(
        ['codigo', 'nome', 'fabricante', 'categoria', 'aplicacao', 'localizacao', 'preco', 'quantidade', 'estoque_minimo'],
        array_keys($tudoErrado->erros()),
        'sem nenhum dado devolve um erro por campo, todos os nove',
    );
    $casos++;

    return $casos;
}

function testeResultado(): int
{
    $casos = 0;

    $limpo = new ValidationResult(['nome' => 'Filtro']);
    afirmarIgual(true, $limpo->valido(), 'resultado sem erro é válido');
    $casos++;

    $comFalha = $limpo->comErro('codigo', 'O código é obrigatório.');
    afirmarIgual(true, $limpo->valido(), 'comErro devolve nova instância e não altera a original');
    $casos++;
    afirmarIgual(false, $comFalha->valido(), 'o novo resultado é inválido');
    $casos++;
    afirmarIgual(['nome' => 'Filtro'], $comFalha->dados(), 'e preserva os dados normalizados');
    $casos++;

    $segunda = $comFalha->comErro('codigo', 'outra mensagem');
    afirmarIgual(
        'O código é obrigatório.',
        $segunda->erros()['codigo'] ?? '',
        'acrescentar erro ao mesmo campo não sobrescreve o primeiro',
    );
    $casos++;

    return $casos;
}
