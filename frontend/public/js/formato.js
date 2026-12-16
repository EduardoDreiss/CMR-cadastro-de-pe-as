/**
 * Formatação e leitura de números no padrão brasileiro.
 * Funções puras: não tocam no DOM, então rodam no Node nos testes.
 */

const formatadorMoeda = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const formatadorDecimal = new Intl.NumberFormat('pt-BR', {
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
});
const formatadorInteiro = new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 0 });

/** Número ou NaN: null, vazio e texto não viram 0 em silêncio. */
function numero(valor) {
  return valor === null || valor === undefined || String(valor).trim() === '' ? NaN : Number(valor);
}

/** Valor monetário com símbolo: 89.9 → "R$ 89,90". */
export function formatarMoeda(valor) {
  return Number.isFinite(numero(valor)) ? formatadorMoeda.format(numero(valor)) : '—';
}

/** Valor com duas casas e sem símbolo (a coluna da tabela já diz "R$"): 1234.5 → "1.234,50". */
export function formatarDecimal(valor) {
  return Number.isFinite(numero(valor)) ? formatadorDecimal.format(numero(valor)) : '—';
}

/** Inteiro com separador de milhar: 12500 → "12.500". */
export function formatarInteiro(valor) {
  return Number.isFinite(numero(valor)) ? formatadorInteiro.format(numero(valor)) : '—';
}

/** Valor para preencher o campo de preço na edição: 89.9 → "89,90". */
export function precoParaCampo(valor) {
  return Number.isFinite(numero(valor)) ? numero(valor).toFixed(2).replace('.', ',') : '';
}
