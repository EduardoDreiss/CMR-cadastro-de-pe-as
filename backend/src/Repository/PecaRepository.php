<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Peca;

/**
 * Contrato de persistência. O serviço depende desta abstração,
 * permitindo trocar SQLite por MySQL sem alterar as regras de negócio.
 */
interface PecaRepository
{
    /**
     * @return Peca[]
     */
    public function todos(): array;

    public function buscar(int $id): ?Peca;

    public function buscarPorCodigo(string $codigo): ?Peca;

    public function criar(Peca $peca): Peca;

    /**
     * @return bool true quando o registro existia e foi alterado
     */
    public function atualizar(Peca $peca): bool;

    /**
     * @return bool true quando o registro existia e foi removido
     */
    public function remover(int $id): bool;
}
