<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/autoload.php';

use App\Domain\Peca;
use App\Repository\PdoPecaRepository;
use App\Repository\PecaRepository;

/**
 * A segunda implementação de PecaRepository: a mesma coleção, sem SQL.
 *
 * Vive junto dos testes porque é um dublê, e existe para provar que as seis
 * promessas da interface não dependem do banco (cap. 9, LSP). As duas coisas
 * que copiamos do SQLite são as que a interface já promete: todos() ordena por
 * nome sem acento e sem diferenciar maiúsculas (id como desempate) e codigo é
 * único. Sem isso o dublê seria mais permissivo que o original, e um dublê
 * permissivo esconde falha em vez de revelar.
 */
final class PecaRepositoryEmMemoria implements PecaRepository
{
    /** @var array<int, Peca> */
    private array $pecas = [];

    private int $proximoId = 1;

    public function todos(): array
    {
        $pecas = array_values($this->pecas);

        usort($pecas, static function (Peca $a, Peca $b): int {
            $porNome = strcmp(
                PdoPecaRepository::chaveDeOrdem($a->nome()),
                PdoPecaRepository::chaveDeOrdem($b->nome()),
            );

            return $porNome !== 0 ? $porNome : (int) $a->id() <=> (int) $b->id();
        });

        return $pecas;
    }

    public function buscar(int $id): ?Peca
    {
        return $this->pecas[$id] ?? null;
    }

    public function buscarPorCodigo(string $codigo): ?Peca
    {
        foreach ($this->pecas as $peca) {
            if ($peca->codigo() === $codigo) {
                return $peca;
            }
        }

        return null;
    }

    public function criar(Peca $peca): Peca
    {
        $this->recusarCodigoRepetido($peca->codigo());

        $gravada = $peca->comId($this->proximoId++);
        $this->pecas[(int) $gravada->id()] = $gravada;

        return $gravada;
    }

    public function atualizar(Peca $peca): bool
    {
        $id = (int) $peca->id();

        if (!isset($this->pecas[$id])) {
            return false;
        }

        $this->recusarCodigoRepetido($peca->codigo(), $id);
        $this->pecas[$id] = $peca;

        return true;
    }

    public function remover(int $id): bool
    {
        if (!isset($this->pecas[$id])) {
            return false;
        }

        unset($this->pecas[$id]);

        return true;
    }

    /**
     * A única promessa que não vem da interface, e sim do esquema: codigo UNIQUE.
     * Lança o mesmo tipo de erro do PDO para que o contrato valha nos dois.
     */
    private function recusarCodigoRepetido(string $codigo, int $ignorarId = 0): void
    {
        $existente = $this->buscarPorCodigo($codigo);

        if ($existente !== null && (int) $existente->id() !== $ignorarId) {
            throw new PDOException('UNIQUE constraint failed: pecas.codigo', 23000);
        }
    }
}
