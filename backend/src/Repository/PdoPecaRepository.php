<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Peca;
use PDO;

final class PdoPecaRepository implements PecaRepository
{
    private const COLUMNS = 'id, codigo, nome, fabricante, categoria, aplicacao, localizacao, preco_centavos, quantidade, estoque_minimo';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function todos(): array
    {
        $statement = $this->pdo->query('SELECT ' . self::COLUMNS . ' FROM pecas ORDER BY id');

        $pecas = array_map([$this, 'hydrate'], $statement->fetchAll());

        // COLLATE NOCASE do SQLite só ignora caixa em ASCII ("Álvaro" iria depois de "Zélia").
        // A ordenação é feita aqui, sem acento e sem caixa; usort é estável, então empate cai no id.
        usort(
            $pecas,
            fn (Peca $a, Peca $b): int => strcmp(self::chaveDeOrdem($a->nome()), self::chaveDeOrdem($b->nome())),
        );

        return $pecas;
    }

    /** Pública para que o dublê dos testes ordene exatamente do mesmo jeito. */
    public static function chaveDeOrdem(string $nome): string
    {
        $semAcento = strtr(mb_strtolower($nome), [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
        ]);

        return $semAcento;
    }

    public function buscar(int $id): ?Peca
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM pecas WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorCodigo(string $codigo): ?Peca
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM pecas WHERE codigo = :codigo');
        $statement->execute(['codigo' => $codigo]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function criar(Peca $peca): Peca
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO pecas (codigo, nome, fabricante, categoria, aplicacao, localizacao, preco_centavos, quantidade, estoque_minimo)
             VALUES (:codigo, :nome, :fabricante, :categoria, :aplicacao, :localizacao, :preco_centavos, :quantidade, :estoque_minimo)',
        );

        $statement->execute($this->toParameters($peca));

        return $peca->comId((int) $this->pdo->lastInsertId());
    }

    public function atualizar(Peca $peca): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE pecas
                SET codigo = :codigo,
                    nome = :nome,
                    fabricante = :fabricante,
                    categoria = :categoria,
                    aplicacao = :aplicacao,
                    localizacao = :localizacao,
                    preco_centavos = :preco_centavos,
                    quantidade = :quantidade,
                    estoque_minimo = :estoque_minimo,
                    atualizado_em = strftime(\'%Y-%m-%dT%H:%M:%SZ\', \'now\')
              WHERE id = :id',
        );

        $statement->execute($this->toParameters($peca) + ['id' => $peca->id()]);

        return $statement->rowCount() > 0;
    }

    public function remover(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM pecas WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    /**
     * @return array<string, string|int>
     */
    private function toParameters(Peca $peca): array
    {
        return [
            'codigo' => $peca->codigo(),
            'nome' => $peca->nome(),
            'fabricante' => $peca->fabricante(),
            'categoria' => $peca->categoria(),
            'aplicacao' => $peca->aplicacao(),
            'localizacao' => $peca->localizacao(),
            'preco_centavos' => $peca->precoCentavos(),
            'quantidade' => $peca->quantidade(),
            'estoque_minimo' => $peca->estoqueMinimo(),
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Peca
    {
        return new Peca(
            (int) $row['id'],
            (string) $row['codigo'],
            (string) $row['nome'],
            (string) $row['fabricante'],
            (string) $row['categoria'],
            (string) $row['aplicacao'],
            (string) $row['localizacao'],
            (int) $row['preco_centavos'],
            (int) $row['quantidade'],
            (int) $row['estoque_minimo'],
        );
    }
}
