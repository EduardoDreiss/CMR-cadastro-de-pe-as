import { statusDoEstoque, textoContador } from '../estoque.js';
import { formatarDecimal, formatarInteiro } from '../formato.js';

/**
 * Tabela de peças: estado de carregamento e renderização das linhas.
 * Consulta o DOM sob demanda (sem efeito colateral no import).
 */

const TOTAL_COLUNAS = 10;

function elemento(seletor) {
  return document.querySelector(seletor);
}

export function exibirCarregando() {
  const corpoTabela = elemento('#corpo-tabela');
  corpoTabela.replaceChildren();

  const linha = document.createElement('tr');
  const celula = document.createElement('td');
  celula.colSpan = TOTAL_COLUNAS;
  celula.className = 'tabela-carregando';
  celula.textContent = 'Carregando peças...';
  linha.append(celula);
  corpoTabela.append(linha);

  elemento('#estado-vazio').hidden = true;
  elemento('#contador').textContent = '';
}

/**
 * `pecas` é a lista já filtrada; `total` é quantas peças existem no cadastro
 * (para o contador "N de M" e para escolher o texto do estado vazio).
 */
export function renderizarTabela(pecas, acoes, total = pecas.length) {
  const corpoTabela = elemento('#corpo-tabela');
  corpoTabela.replaceChildren();

  pecas.forEach((peca) => {
    corpoTabela.append(criarLinha(peca, acoes));
  });

  const vazio = elemento('#estado-vazio');

  vazio.hidden = pecas.length > 0;
  vazio.textContent = total === 0
    ? 'Nenhuma peça cadastrada ainda. Use o formulário acima para começar.'
    : 'Nenhuma peça encontrada com a busca e o filtro atuais.';

  elemento('#contador').textContent = textoContador(pecas.length, total);
}

function criarLinha(peca, acoes) {
  const linha = document.createElement('tr');
  linha.append(
    criarCelula(peca.codigo, 'col-codigo'),
    criarCelulaPeca(peca),
    criarCelula(peca.categoria, 'col-texto'),
    criarCelula(peca.aplicacao, 'col-texto col-aplicacao'),
    criarCelula(formatarDecimal(peca.preco), 'col-numero'),
    criarCelula(formatarInteiro(peca.quantidade), 'col-numero'),
    criarCelula(formatarInteiro(peca.estoque_minimo), 'col-numero'),
    criarCelula(peca.localizacao, 'col-texto'),
    criarCelulaStatus(peca),
    criarCelulaAcoes(peca, acoes),
  );

  return linha;
}

function criarCelula(texto, classe = '') {
  const celula = document.createElement('td');
  celula.textContent = texto;
  celula.className = classe;

  return celula;
}

/** Nome em destaque e fabricante em subtexto, na mesma célula. */
function criarCelulaPeca(peca) {
  const celula = document.createElement('td');
  celula.className = 'col-peca';

  const nome = document.createElement('span');
  nome.className = 'peca-nome';
  nome.textContent = peca.nome;

  const fabricante = document.createElement('span');
  fabricante.className = 'peca-fabricante';
  fabricante.textContent = peca.fabricante;

  celula.append(nome, fabricante);

  return celula;
}

function criarCelulaStatus(peca) {
  const celula = document.createElement('td');
  const status = statusDoEstoque(peca);

  const selo = document.createElement('span');
  selo.className = `selo selo--${status.codigo}`;
  selo.textContent = status.rotulo;

  celula.append(selo);

  return celula;
}

function criarCelulaAcoes(peca, { aoEditar, aoRemover }) {
  const celula = document.createElement('td');
  const grupo = document.createElement('div');
  grupo.className = 'grupo-acoes';

  const botaoEditar = document.createElement('button');
  botaoEditar.type = 'button';
  botaoEditar.className = 'botao-acao';
  botaoEditar.textContent = 'Editar';
  botaoEditar.setAttribute('aria-label', `Editar ${peca.nome}`);
  botaoEditar.addEventListener('click', () => aoEditar(peca.id));

  const botaoRemover = document.createElement('button');
  botaoRemover.type = 'button';
  botaoRemover.className = 'botao-acao botao-acao--perigo';
  botaoRemover.textContent = 'Excluir';
  botaoRemover.setAttribute('aria-label', `Excluir ${peca.nome}`);
  botaoRemover.addEventListener('click', () => aoRemover(peca));

  grupo.append(botaoEditar, botaoRemover);
  celula.append(grupo);

  return celula;
}
