<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Validação de campos independente de HTTP e de banco de dados.
 * Devolve os dados normalizados e os erros por campo dentro de um
 * ValidationResult, sem arrays soltos.
 *
 * Campos de texto saem como string; preço sai em centavos (int) na chave
 * "preco_centavos"; quantidade e estoque_minimo saem como int.
 */
final class PecaValidator implements PecaValidatorInterface
{
    private const CODIGO_MINIMO = 3;
    private const CODIGO_MAXIMO = 20;
    private const NOME_MINIMO = 3;
    private const NOME_MAXIMO = 100;
    private const FABRICANTE_MINIMO = 2;
    private const FABRICANTE_MAXIMO = 60;
    private const CATEGORIA_MINIMO = 3;
    private const CATEGORIA_MAXIMO = 40;
    private const APLICACAO_MINIMO = 3;
    private const APLICACAO_MAXIMO = 120;
    private const LOCALIZACAO_MINIMO = 2;
    private const LOCALIZACAO_MAXIMO = 20;

    private const PRECO_MAXIMO_CENTAVOS = 99999999;
    private const INTEIRO_MAXIMO = 999999;

    // \p{M} aceita acentos decompostos (NFD); ’ é o apóstrofo tipográfico.
    // Deve começar com letra ou dígito.
    private const PADRAO_TEXTO = "/^[\p{L}\p{N}][\p{L}\p{M}\p{N} .,\-\/()'’\"+%]*$/u";
    private const PADRAO_APLICACAO = "/^[\p{L}\p{N}][\p{L}\p{M}\p{N} .,\-\/()'’\"+%;:]*$/u";

    /**
     * @param array<string, mixed> $dados
     */
    public function validar(array $dados): ValidationResult
    {
        $normalizados = [];
        $erros = [];

        $this->registrar($normalizados, $erros, 'codigo', $this->validarCodigo($this->texto($dados, 'codigo')));
        $this->registrar($normalizados, $erros, 'nome', $this->validarTexto(
            $this->texto($dados, 'nome'),
            'O nome',
            false,
            self::NOME_MINIMO,
            self::NOME_MAXIMO,
            self::PADRAO_TEXTO,
        ));
        $this->registrar($normalizados, $erros, 'fabricante', $this->validarTexto(
            $this->texto($dados, 'fabricante'),
            'O fabricante',
            false,
            self::FABRICANTE_MINIMO,
            self::FABRICANTE_MAXIMO,
            self::PADRAO_TEXTO,
        ));
        $this->registrar($normalizados, $erros, 'categoria', $this->validarTexto(
            $this->texto($dados, 'categoria'),
            'A categoria',
            true,
            self::CATEGORIA_MINIMO,
            self::CATEGORIA_MAXIMO,
            self::PADRAO_TEXTO,
        ));
        $this->registrar($normalizados, $erros, 'aplicacao', $this->validarTexto(
            $this->texto($dados, 'aplicacao'),
            'A aplicação',
            true,
            self::APLICACAO_MINIMO,
            self::APLICACAO_MAXIMO,
            self::PADRAO_APLICACAO,
        ));
        $this->registrar($normalizados, $erros, 'localizacao', $this->validarLocalizacao($this->texto($dados, 'localizacao')));

        [$centavos, $erroPreco] = $this->validarPreco($dados['preco'] ?? null);
        $normalizados['preco_centavos'] = $centavos;

        if ($erroPreco !== null) {
            $erros['preco'] = $erroPreco;
        }

        $this->registrar($normalizados, $erros, 'quantidade', $this->validarInteiro(
            $dados['quantidade'] ?? null,
            'A quantidade',
            true,
        ));
        $this->registrar($normalizados, $erros, 'estoque_minimo', $this->validarInteiro(
            $dados['estoque_minimo'] ?? null,
            'O estoque mínimo',
            false,
        ));

        return new ValidationResult($normalizados, $erros);
    }

    /**
     * @param array<string, string|int> $normalizados
     * @param array<string, string> $erros
     * @param array{0: string|int, 1: ?string} $resultado
     */
    private function registrar(array &$normalizados, array &$erros, string $campo, array $resultado): void
    {
        [$valor, $erro] = $resultado;
        $normalizados[$campo] = $valor;

        if ($erro !== null) {
            $erros[$campo] = $erro;
        }
    }

    /**
     * Texto aparado, ou null quando o tipo enviado não é texto (array, bool).
     * Número JSON é aceito e tratado como texto; ausente conta como vazio.
     *
     * @param array<string, mixed> $dados
     */
    private function texto(array $dados, string $campo): ?string
    {
        $valor = $dados[$campo] ?? '';

        if (is_string($valor)) {
            return trim($valor);
        }

        if (is_int($valor) || is_float($valor)) {
            return trim((string) $valor);
        }

        return null;
    }

    private function normalizarEspacos(string $valor): string
    {
        return trim(preg_replace('/\s+/u', ' ', $valor) ?? $valor);
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    private function validarCodigo(?string $bruto): array
    {
        if ($bruto === null) {
            return ['', 'O código deve ser um texto.'];
        }

        // Letras sem acento, dígitos, ponto, hífen e sublinhado; a validação
        // olha o valor original (antes do strtoupper) para não aceitar, por
        // exemplo, "ı" que viraria "I" ao ser convertido.
        $erro = $this->erroDeTexto($bruto, 'O código', false, self::CODIGO_MINIMO, self::CODIGO_MAXIMO);

        if ($erro === null
            && (preg_match('/^[A-Za-z0-9._-]+$/', $bruto) !== 1 || preg_match('/[A-Za-z0-9]/', $bruto) !== 1)
        ) {
            $erro = 'O código contém caracteres inválidos.';
        }

        return [strtoupper($bruto), $erro];
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    private function validarLocalizacao(?string $bruto): array
    {
        if ($bruto === null) {
            return ['', 'A localização deve ser um texto.'];
        }

        $valor = $this->normalizarEspacos($bruto);
        $erro = $this->erroDeTexto($valor, 'A localização', true, self::LOCALIZACAO_MINIMO, self::LOCALIZACAO_MAXIMO);

        // Só caracteres permitidos e ao menos uma letra ou dígito (rejeita "----").
        if ($erro === null
            && (preg_match('/^[A-Za-z0-9 ._-]+$/', $valor) !== 1 || preg_match('/[A-Za-z0-9]/', $valor) !== 1)
        ) {
            $erro = 'A localização contém caracteres inválidos.';
        }

        return [$valor, $erro];
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    private function validarTexto(
        ?string $bruto,
        string $sujeito,
        bool $feminino,
        int $minimo,
        int $maximo,
        string $padrao,
    ): array {
        if ($bruto === null) {
            return ['', $sujeito . ' deve ser um texto.'];
        }

        $valor = $this->normalizarEspacos($bruto);
        $erro = $this->erroDeTexto($valor, $sujeito, $feminino, $minimo, $maximo);

        if ($erro === null && preg_match($padrao, $valor) !== 1) {
            $erro = $sujeito . ' contém caracteres inválidos.';
        }

        return [$valor, $erro];
    }

    /** Obrigatório, mínimo e máximo de caracteres (as regras de caracteres ficam com quem chama). */
    private function erroDeTexto(string $valor, string $sujeito, bool $feminino, int $minimo, int $maximo): ?string
    {
        if ($valor === '') {
            return sprintf('%s é %s.', $sujeito, $feminino ? 'obrigatória' : 'obrigatório');
        }

        if (mb_strlen($valor) < $minimo) {
            return sprintf('%s deve ter no mínimo %d caracteres.', $sujeito, $minimo);
        }

        if (mb_strlen($valor) > $maximo) {
            return sprintf('%s deve ter no máximo %d caracteres.', $sujeito, $maximo);
        }

        return null;
    }

    /**
     * Preço em reais (número JSON ou texto "89,90"/"89.90") → centavos.
     *
     * @return array{0: int, 1: ?string}
     */
    private function validarPreco(mixed $bruto): array
    {
        if ($bruto === null || (is_string($bruto) && trim($bruto) === '')) {
            return [0, 'O preço é obrigatório.'];
        }

        if (is_int($bruto) || is_float($bruto)) {
            return $this->precoDeNumero((float) $bruto);
        }

        if (is_string($bruto)) {
            return $this->precoDeTexto(trim($bruto));
        }

        return [0, 'O preço deve ser um número.'];
    }

    /**
     * @return array{0: int, 1: ?string}
     */
    private function precoDeNumero(float $valor): array
    {
        if (!is_finite($valor)) {
            return [0, 'O preço deve ser um número.'];
        }

        if ($valor <= 0) {
            return [0, 'O preço deve ser maior que zero.'];
        }

        if ($valor > 999999.99) {
            return [0, 'O preço deve ser no máximo 999999,99.'];
        }

        // round() evita o erro de ponto flutuante: 0.07 * 100 = 7.000000000000001.
        $centavos = (int) round($valor * 100);

        if (abs($valor * 100 - $centavos) > 1e-6) {
            return [0, 'O preço deve ter no máximo 2 casas decimais.'];
        }

        return [$centavos, null];
    }

    /**
     * @return array{0: int, 1: ?string}
     */
    private function precoDeTexto(string $texto): array
    {
        if (preg_match('/^(-?)(\d+)(?:[.,](\d+))?$/', $texto, $partes) !== 1) {
            return [0, 'O preço deve ser um número.'];
        }

        $negativo = $partes[1] === '-';
        $inteiro = ltrim($partes[2], '0');
        $fracao = $partes[3] ?? '';

        $zero = $inteiro === '' && trim($fracao, '0') === '';

        if ($negativo || $zero) {
            return [0, 'O preço deve ser maior que zero.'];
        }

        if (strlen($inteiro) > 6) {
            return [0, 'O preço deve ser no máximo 999999,99.'];
        }

        $centavos = (int) ($inteiro === '' ? '0' : $inteiro) * 100
            + (int) str_pad(substr($fracao, 0, 2), 2, '0');

        // 999999,999 passa de 999999,99 mesmo com a parte inteira de seis dígitos.
        if ($centavos === self::PRECO_MAXIMO_CENTAVOS && trim(substr($fracao, 2), '0') !== '') {
            return [0, 'O preço deve ser no máximo 999999,99.'];
        }

        if (strlen($fracao) > 2) {
            return [0, 'O preço deve ter no máximo 2 casas decimais.'];
        }

        return [$centavos, null];
    }

    /**
     * Inteiro de 0 a 999999: int JSON, float sem fração ou texto só com dígitos.
     *
     * @return array{0: int, 1: ?string}
     */
    private function validarInteiro(mixed $bruto, string $sujeito, bool $feminino): array
    {
        if ($bruto === null || (is_string($bruto) && trim($bruto) === '')) {
            return [0, sprintf('%s é %s.', $sujeito, $feminino ? 'obrigatória' : 'obrigatório')];
        }

        $invalido = [0, sprintf('%s deve ser um número inteiro.', $sujeito)];
        $negativo = [0, sprintf('%s não pode ser %s.', $sujeito, $feminino ? 'negativa' : 'negativo')];
        $grande = [0, sprintf('%s deve ser no máximo %d.', $sujeito, self::INTEIRO_MAXIMO)];

        if (is_float($bruto)) {
            if (!is_finite($bruto) || floor($bruto) !== $bruto) {
                return $invalido;
            }

            if ($bruto < 0) {
                return $negativo;
            }

            return $bruto > self::INTEIRO_MAXIMO ? $grande : [(int) $bruto, null];
        }

        if (is_int($bruto)) {
            if ($bruto < 0) {
                return $negativo;
            }

            return $bruto > self::INTEIRO_MAXIMO ? $grande : [$bruto, null];
        }

        if (!is_string($bruto) || preg_match('/^(-?)(\d+)$/', trim($bruto), $partes) !== 1) {
            return $invalido;
        }

        $digitos = ltrim($partes[2], '0');

        if ($partes[1] === '-' && $digitos !== '') {
            return $negativo;
        }

        if (strlen($digitos) > 6) {
            return $grande;
        }

        $valor = (int) ($digitos === '' ? '0' : $digitos);

        return $valor > self::INTEIRO_MAXIMO ? $grande : [$valor, null];
    }
}
