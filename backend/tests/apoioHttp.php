<?php

declare(strict_types=1);

/**
 * Apoio da suíte HTTP: um pedido à API, o corpo decodificado e peças
 * descartáveis com código inédito. Sem estado global — cada chamada devolve
 * o que o teste precisa.
 */

/**
 * @param array<string, mixed>|null $dados
 * @param array<string, string> $cabecalhos
 * @return array{status: int, corpo: string, cabecalhos: array<string, string>}
 */
function api(string $metodo, string $caminho, ?array $dados = null, array $cabecalhos = []): array
{
    $corpo = $dados === null ? null : json_encode($dados, JSON_UNESCAPED_UNICODE);

    return requisitar(URL . $caminho, $metodo, $corpo, $cabecalhos + [
        'Content-Type' => 'application/json',
    ]);
}

/**
 * @param array{status: int, corpo: string, cabecalhos: array<string, string>} $resposta
 * @return array<string, mixed>
 */
function corpo(array $resposta): array
{
    $dados = json_decode($resposta['corpo'], true);

    return is_array($dados) ? $dados : [];
}

/**
 * Código válido e inédito (até 20 caracteres): prefixo + aleatório.
 * Aleatório de propósito — duas pessoas rodando a suíte ao mesmo tempo não
 * disputam o mesmo código no UNIQUE nem apagam a peça uma da outra.
 */
function codigoNovo(): string
{
    return 'T-' . strtoupper(bin2hex(random_bytes(6)));
}

/**
 * @param array<string, mixed> $troca
 * @return array<string, mixed>
 */
function peca(array $troca = []): array
{
    return $troca + [
        'codigo' => codigoNovo(),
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

function cadastrar(array $dados): int
{
    return (int) (corpo(api('POST', '/pecas', $dados))['data']['id'] ?? 0);
}

function apagar(int $id): void
{
    if ($id > 0) {
        api('DELETE', '/pecas/' . $id);
    }
}
