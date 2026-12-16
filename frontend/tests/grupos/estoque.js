import {
  calcularIndicadores, filtrarPecas, normalizarBusca, statusDoEstoque, textoContador,
} from '../../public/js/estoque.js';
import { afirmarIgual } from '../assertivas.js';

const pecas = [
  {
    id: 1, codigo: 'FRE-0001', nome: 'Pastilha de freio', fabricante: 'Bosch', categoria: 'Freios',
    aplicacao: 'Gol G5 1.0', preco: 89.9, quantidade: 10, estoque_minimo: 5, localizacao: 'A-01',
  },
  {
    id: 2, codigo: 'IGN-0002', nome: 'Vela de ignição', fabricante: 'NGK', categoria: 'Ignição',
    aplicacao: 'Fox 1.6; Polo 1.6', preco: 24.5, quantidade: 3, estoque_minimo: 5, localizacao: 'B-02',
  },
  {
    id: 3, codigo: 'FIL-0003', nome: 'Filtro de óleo', fabricante: 'Mann', categoria: 'Filtros',
    aplicacao: 'Onix 1.0', preco: 0.1, quantidade: 0, estoque_minimo: 4, localizacao: 'C-03',
  },
];

/** Regras puras do estoque: status, busca, filtro e indicadores. */
export function testeEstoque() {
  let casos = 0;

  afirmarIgual('ok', statusDoEstoque({ quantidade: 6, estoque_minimo: 5 }).codigo, 'acima do mínimo é "ok"');
  casos += 1;
  afirmarIgual('baixo', statusDoEstoque({ quantidade: 5, estoque_minimo: 5 }).codigo, 'igual ao mínimo é "baixo"');
  casos += 1;
  afirmarIgual('baixo', statusDoEstoque({ quantidade: 1, estoque_minimo: 5 }).codigo, 'abaixo do mínimo é "baixo"');
  casos += 1;
  afirmarIgual('sem-estoque', statusDoEstoque({ quantidade: 0, estoque_minimo: 5 }).codigo, 'zero é "sem-estoque"');
  casos += 1;
  afirmarIgual('sem-estoque', statusDoEstoque({ quantidade: 0, estoque_minimo: 0 }).codigo, 'zero com mínimo zero continua "sem-estoque"');
  casos += 1;
  afirmarIgual('ok', statusDoEstoque({ quantidade: 1, estoque_minimo: 0 }).codigo, 'mínimo zero com saldo é "ok"');
  casos += 1;
  afirmarIgual('Sem estoque', statusDoEstoque({ quantidade: 0, estoque_minimo: 1 }).rotulo, 'rótulo de sem estoque');
  casos += 1;
  afirmarIgual('Estoque baixo', statusDoEstoque({ quantidade: 1, estoque_minimo: 1 }).rotulo, 'rótulo de estoque baixo');
  casos += 1;
  afirmarIgual('Em estoque', statusDoEstoque({ quantidade: 9, estoque_minimo: 1 }).rotulo, 'rótulo de em estoque');
  casos += 1;

  afirmarIgual('ignicao', normalizarBusca('  IGNIÇÃO '), 'busca ignora caixa, acento e bordas');
  casos += 1;
  afirmarIgual('ignicao', normalizarBusca('igniça\u0303o'), 'busca ignora acento decomposto');
  casos += 1;

  afirmarIgual([1, 2, 3], filtrarPecas(pecas, {}).map((p) => p.id), 'sem filtro devolve tudo');
  casos += 1;
  afirmarIgual([2], filtrarPecas(pecas, { busca: 'ignicao' }).map((p) => p.id), 'busca sem acento acha "Ignição"');
  casos += 1;
  afirmarIgual([3], filtrarPecas(pecas, { busca: 'FILTRO ÓLEO' }).map((p) => p.id), 'várias palavras, qualquer ordem de caixa');
  casos += 1;
  afirmarIgual([1], filtrarPecas(pecas, { busca: 'bosch' }).map((p) => p.id), 'busca por fabricante');
  casos += 1;
  afirmarIgual([1], filtrarPecas(pecas, { busca: 'fre-0001' }).map((p) => p.id), 'busca por código');
  casos += 1;
  afirmarIgual([2], filtrarPecas(pecas, { busca: 'polo' }).map((p) => p.id), 'busca por aplicação');
  casos += 1;
  afirmarIgual([3], filtrarPecas(pecas, { busca: 'filtros' }).map((p) => p.id), 'busca por categoria');
  casos += 1;
  afirmarIgual([], filtrarPecas(pecas, { busca: 'inexistente' }).map((p) => p.id), 'busca sem resultado');
  casos += 1;
  afirmarIgual([1], filtrarPecas(pecas, { status: 'ok' }).map((p) => p.id), 'filtro por "ok"');
  casos += 1;
  afirmarIgual([2], filtrarPecas(pecas, { status: 'baixo' }).map((p) => p.id), 'filtro por "baixo"');
  casos += 1;
  afirmarIgual([3], filtrarPecas(pecas, { status: 'sem-estoque' }).map((p) => p.id), 'filtro por "sem-estoque"');
  casos += 1;
  afirmarIgual([], filtrarPecas(pecas, { busca: 'bosch', status: 'baixo' }).map((p) => p.id), 'busca e status combinados');
  casos += 1;

  afirmarIgual(
    { total: 3, unidades: 13, valorTotal: 972.5, alertas: 2 },
    calcularIndicadores(pecas),
    'indicadores: total, unidades, valor (preço x quantidade) e alertas',
  );
  casos += 1;
  afirmarIgual(
    { total: 0, unidades: 0, valorTotal: 0, alertas: 0 },
    calcularIndicadores([]),
    'indicadores de lista vazia',
  );
  casos += 1;
  afirmarIgual(
    0.3,
    calcularIndicadores([{ preco: 0.1, quantidade: 1, estoque_minimo: 0 }, { preco: 0.2, quantidade: 1, estoque_minimo: 0 }]).valorTotal,
    'soma em centavos evita 0,1 + 0,2 = 0,30000000000000004',
  );
  casos += 1;

  afirmarIgual('3 de 10 peças', textoContador(3, 10), 'contador "N de M peças"');
  casos += 1;
  afirmarIgual('1 de 1 peça', textoContador(1, 1), 'contador no singular');
  casos += 1;
  afirmarIgual('0 de 0 peças', textoContador(0, 0), 'contador com cadastro vazio');
  casos += 1;

  return casos;
}
