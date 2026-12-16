import { formatarInteiro, formatarMoeda } from '../formato.js';

/** Cartões de indicadores do topo da página. */
export function renderizarIndicadores({ total, unidades, valorTotal, alertas }) {
  document.querySelector('#ind-total').textContent = formatarInteiro(total);
  document.querySelector('#ind-unidades').textContent = formatarInteiro(unidades);
  document.querySelector('#ind-valor').textContent = formatarMoeda(valorTotal);
  document.querySelector('#ind-alertas').textContent = formatarInteiro(alertas);
}
