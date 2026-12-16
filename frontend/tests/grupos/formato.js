import { formatarDecimal, formatarInteiro, formatarMoeda, precoParaCampo } from '../../public/js/formato.js';
import { afirmarIgual } from '../assertivas.js';

/** O Intl usa espaço não separável após "R$"; troca por espaço comum para comparar. */
const comum = (texto) => texto.replace(/\u00a0/g, ' ');

/** Formatação numérica no padrão brasileiro. */
export function testeFormato() {
  let casos = 0;

  afirmarIgual('R$ 89,90', comum(formatarMoeda(89.9)), 'moeda com duas casas');
  casos += 1;
  afirmarIgual('R$ 1.234,50', comum(formatarMoeda(1234.5)), 'moeda com separador de milhar');
  casos += 1;
  afirmarIgual('R$ 0,00', comum(formatarMoeda(0)), 'moeda zero');
  casos += 1;
  afirmarIgual('R$ 999.999,99', comum(formatarMoeda(999999.99)), 'moeda no máximo');
  casos += 1;
  afirmarIgual('—', formatarMoeda(undefined), 'valor ausente vira traço');
  casos += 1;
  afirmarIgual('—', formatarMoeda('abc'), 'valor não numérico vira traço');
  casos += 1;

  afirmarIgual('1.234,50', formatarDecimal(1234.5), 'decimal sem símbolo');
  casos += 1;
  afirmarIgual('12.500', formatarInteiro(12500), 'inteiro com milhar');
  casos += 1;
  afirmarIgual('0', formatarInteiro(0), 'inteiro zero');
  casos += 1;

  afirmarIgual('89,90', precoParaCampo(89.9), 'preço para o campo usa vírgula e duas casas');
  casos += 1;
  afirmarIgual('90,00', precoParaCampo(90), 'preço inteiro ganha casas');
  casos += 1;
  afirmarIgual('', precoParaCampo(null), 'preço ausente vira campo vazio');
  casos += 1;

  return casos;
}
