<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Entidade de domínio: não conhece HTTP nem banco de dados.
 * O preço fica em centavos (inteiro) para evitar erro de ponto flutuante;
 * a conversão para reais é problema da camada HTTP (PecaPresenter).
 */
final class Peca
{
    public function __construct(
        private readonly ?int $id,
        private readonly string $codigo,
        private readonly string $nome,
        private readonly string $fabricante,
        private readonly string $categoria,
        private readonly string $aplicacao,
        private readonly string $localizacao,
        private readonly int $precoCentavos,
        private readonly int $quantidade,
        private readonly int $estoqueMinimo,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function codigo(): string
    {
        return $this->codigo;
    }

    public function nome(): string
    {
        return $this->nome;
    }

    public function fabricante(): string
    {
        return $this->fabricante;
    }

    public function categoria(): string
    {
        return $this->categoria;
    }

    public function aplicacao(): string
    {
        return $this->aplicacao;
    }

    public function localizacao(): string
    {
        return $this->localizacao;
    }

    public function precoCentavos(): int
    {
        return $this->precoCentavos;
    }

    public function quantidade(): int
    {
        return $this->quantidade;
    }

    public function estoqueMinimo(): int
    {
        return $this->estoqueMinimo;
    }

    /**
     * Devolve uma cópia com o identificador atribuído pela persistência.
     * Mantém a entidade imutável, sem expor setter.
     */
    public function comId(int $id): self
    {
        return new self(
            $id,
            $this->codigo,
            $this->nome,
            $this->fabricante,
            $this->categoria,
            $this->aplicacao,
            $this->localizacao,
            $this->precoCentavos,
            $this->quantidade,
            $this->estoqueMinimo,
        );
    }
}
