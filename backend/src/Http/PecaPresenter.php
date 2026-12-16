<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Peca;

/**
 * Converte a entidade no contrato JSON da API.
 * Fica na camada HTTP para que o domínio não conheça o formato de resposta
 * (é aqui que centavos viram reais).
 */
final class PecaPresenter
{
    /**
     * @return array{id: int|null, codigo: string, nome: string, fabricante: string, categoria: string, aplicacao: string, localizacao: string, preco: float, quantidade: int, estoque_minimo: int}
     */
    public static function toArray(Peca $peca): array
    {
        return [
            'id' => $peca->id(),
            'codigo' => $peca->codigo(),
            'nome' => $peca->nome(),
            'fabricante' => $peca->fabricante(),
            'categoria' => $peca->categoria(),
            'aplicacao' => $peca->aplicacao(),
            'localizacao' => $peca->localizacao(),
            // Sempre float (90.0, não 90), mesmo quando os centavos são redondos.
            'preco' => $peca->precoCentavos() / 100,
            'quantidade' => $peca->quantidade(),
            'estoque_minimo' => $peca->estoqueMinimo(),
        ];
    }
}
