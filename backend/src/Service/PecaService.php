<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Peca;
use App\Domain\PecaValidatorInterface;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\PecaRepository;

/**
 * Regras de negócio do cadastro de peças.
 * Não conhece HTTP (não lê $_POST, não monta JSON).
 */
final class PecaService
{
    /** Mesma frase no 422 (pré-checagem) e no 409 (UNIQUE do banco). */
    public const MENSAGEM_CODIGO_DUPLICADO = 'Já existe uma peça cadastrada com este código.';

    public function __construct(
        private readonly PecaRepository $repository,
        private readonly PecaValidatorInterface $validator,
    ) {
    }

    /**
     * @return Peca[]
     */
    public function listar(): array
    {
        return $this->repository->todos();
    }

    public function buscar(int $id): Peca
    {
        $peca = $this->repository->buscar($id);

        if ($peca === null) {
            throw new NotFoundException('Peça não encontrada.');
        }

        return $peca;
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function criar(array $dados): Peca
    {
        $validados = $this->validar($dados, null);

        return $this->repository->criar($this->montar(null, $validados));
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function atualizar(int $id, array $dados): Peca
    {
        // 404 antes de validar: recurso inexistente é o erro mais específico.
        $this->buscar($id);

        $peca = $this->montar($id, $this->validar($dados, $id));

        // O retorno bool cobre a corrida entre a leitura acima e a escrita.
        if (!$this->repository->atualizar($peca)) {
            throw new NotFoundException('Peça não encontrada.');
        }

        return $peca;
    }

    public function remover(int $id): void
    {
        if (!$this->repository->remover($id)) {
            throw new NotFoundException('Peça não encontrada.');
        }
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, string|int>
     */
    private function validar(array $dados, ?int $idIgnorado): array
    {
        $resultado = $this->validator->validar($dados);

        // O código só pode ser comparado quando o próprio campo passou na validação
        // (assim o valor normalizado existe). Erros nos outros campos não impedem
        // a checagem: o usuário vê os dois problemas na mesma resposta.
        if (!isset($resultado->erros()['codigo']) && $this->codigoPertenceAOutraPeca((string) $resultado->dados()['codigo'], $idIgnorado)) {
            $resultado = $resultado->comErro('codigo', self::MENSAGEM_CODIGO_DUPLICADO);
        }

        if (!$resultado->valido()) {
            throw new ValidationException($resultado->erros());
        }

        return $resultado->dados();
    }

    private function codigoPertenceAOutraPeca(string $codigo, ?int $idIgnorado): bool
    {
        $encontrada = $this->repository->buscarPorCodigo($codigo);

        return $encontrada !== null && $encontrada->id() !== $idIgnorado;
    }

    /**
     * @param array<string, string|int> $dados
     */
    private function montar(?int $id, array $dados): Peca
    {
        return new Peca(
            $id,
            (string) $dados['codigo'],
            (string) $dados['nome'],
            (string) $dados['fabricante'],
            (string) $dados['categoria'],
            (string) $dados['aplicacao'],
            (string) $dados['localizacao'],
            (int) $dados['preco_centavos'],
            (int) $dados['quantidade'],
            (int) $dados['estoque_minimo'],
        );
    }
}
