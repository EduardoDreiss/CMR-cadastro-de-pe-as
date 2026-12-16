import { formatarInteiro } from './formato.js';

/**
 * Regras de negócio do estoque, todas puras (sem DOM):
 * status da peça, busca/filtro da lista e indicadores do painel.
 */

export const STATUS = {
  SEM_ESTOQUE: 'sem-estoque',
  BAIXO: 'baixo',
  OK: 'ok',
};

const ROTULOS = {
  [STATUS.SEM_ESTOQUE]: 'Sem estoque',
  [STATUS.BAIXO]: 'Estoque baixo',
  [STATUS.OK]: 'Em estoque',
};

/**
 * Status de uma peça. A ordem importa: quantidade 0 é "sem estoque"
 * mesmo quando o estoque mínimo também é 0.
 */
export function statusDoEstoque(peca) {
  const quantidade = Number(peca.quantidade);
  const minimo = Number(peca.estoque_minimo);

  if (quantidade <= 0) {
    return { codigo: STATUS.SEM_ESTOQUE, rotulo: ROTULOS[STATUS.SEM_ESTOQUE] };
  }

  if (quantidade <= minimo) {
    return { codigo: STATUS.BAIXO, rotulo: ROTULOS[STATUS.BAIXO] };
  }

  return { codigo: STATUS.OK, rotulo: ROTULOS[STATUS.OK] };
}

/** Minúsculas e sem acento: "Vela de Ignição" e "vela de ignicao" se encontram. */
export function normalizarBusca(texto) {
  return String(texto ?? '')
    .normalize('NFD')
    .replace(/\p{M}/gu, '')
    .toLowerCase()
    .trim();
}

function textoPesquisavel(peca) {
  return normalizarBusca(
    [peca.codigo, peca.nome, peca.fabricante, peca.categoria, peca.aplicacao].join(' '),
  );
}

/**
 * Filtra por texto (todas as palavras digitadas precisam aparecer em algum
 * dos campos) e por status ('' = todos).
 */
export function filtrarPecas(pecas, { busca = '', status = '' } = {}) {
  const termos = normalizarBusca(busca).split(/\s+/).filter(Boolean);

  return pecas.filter((peca) => {
    if (status !== '' && statusDoEstoque(peca).codigo !== status) {
      return false;
    }

    const texto = textoPesquisavel(peca);

    return termos.every((termo) => texto.includes(termo));
  });
}

/**
 * Indicadores calculados no cliente a partir da lista.
 * O valor em estoque é somado em centavos inteiros para evitar erro de
 * ponto flutuante (0,1 + 0,2 ≠ 0,3).
 */
export function calcularIndicadores(pecas) {
  let unidades = 0;
  let centavos = 0;
  let alertas = 0;

  pecas.forEach((peca) => {
    const quantidade = Number(peca.quantidade) || 0;

    unidades += quantidade;
    centavos += Math.round(Number(peca.preco) * 100) * quantidade;

    if (statusDoEstoque(peca).codigo !== STATUS.OK) {
      alertas += 1;
    }
  });

  return { total: pecas.length, unidades, valorTotal: centavos / 100, alertas };
}

/** Texto do contador da lista: "3 de 10 peças". */
export function textoContador(exibidas, total) {
  return `${formatarInteiro(exibidas)} de ${formatarInteiro(total)} ${total === 1 ? 'peça' : 'peças'}`;
}
