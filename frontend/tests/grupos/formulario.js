import {
  definirEnvioEmAndamento, iniciarEdicao, limparFormulario, mostrarErros, obterDadosFormulario, obterIdEmEdicao,
} from '../../public/js/ui/formulario.js';
import { afirmarIgual } from '../assertivas.js';

const CAMPOS = [
  'codigo', 'nome', 'fabricante', 'categoria', 'aplicacao',
  'preco', 'quantidade', 'estoque_minimo', 'localizacao',
];

/** Elemento falso: só o que o módulo do formulário lê e escreve. */
function elementoFalso() {
  const classes = new Set();
  const atributos = new Map();

  return {
    value: '',
    textContent: '',
    hidden: false,
    disabled: false,
    focado: false,
    rolou: null,
    classes,
    atributos,
    classList: { add: (c) => classes.add(c), remove: (c) => classes.delete(c) },
    setAttribute: (n, v) => atributos.set(n, v),
    removeAttribute: (n) => atributos.delete(n),
    focus() { this.focado = true; },
    scrollIntoView(opcoes) { this.rolou = opcoes; },
    reset() { /* o reset real é simulado abaixo, campo a campo */ },
    addEventListener() {},
  };
}

/** Monta um `document` falso com os mesmos ids e data-erro-de do index.html. */
function instalarDocumentoFalso() {
  const porSeletor = new Map();
  const erros = [];

  CAMPOS.forEach((campo) => {
    porSeletor.set(`#${campo}`, elementoFalso());

    const erro = elementoFalso();
    erro.hidden = true;
    porSeletor.set(`[data-erro-de="${campo}"]`, erro);
    erros.push(erro);
  });

  ['#peca-id', '#titulo-formulario', '#botao-salvar', '#botao-cancelar', '#form-peca'].forEach((seletor) => {
    porSeletor.set(seletor, elementoFalso());
  });

  porSeletor.get('#botao-cancelar').hidden = true;
  porSeletor.get('#form-peca').reset = () => {
    CAMPOS.forEach((campo) => { porSeletor.get(`#${campo}`).value = ''; });
  };

  globalThis.document = {
    querySelector: (seletor) => porSeletor.get(seletor),
    querySelectorAll: (seletor) => (seletor === '[data-erro-de]' ? erros : []),
  };

  return porSeletor;
}

/**
 * Formulário: leitura de dados, erros por campo e modo de edição.
 * Usa um DOM falso mínimo, então roda no Node sem navegador.
 */
export function testeFormulario() {
  let casos = 0;
  const dom = instalarDocumentoFalso();

  try {
    dom.get('#codigo').value = 'fre-0001';
    dom.get('#preco').value = '89,90';
    dom.get('#quantidade').value = '15';

    const lidos = obterDadosFormulario();

    afirmarIgual(CAMPOS, Object.keys(lidos), 'lê os nove campos');
    casos += 1;
    afirmarIgual('fre-0001', lidos.codigo, 'devolve o texto exatamente como digitado');
    casos += 1;
    afirmarIgual('89,90', lidos.preco, 'preço continua texto até a validação');
    casos += 1;
    afirmarIgual(null, obterIdEmEdicao(), 'sem id oculto não há edição');
    casos += 1;

    mostrarErros({ codigo: 'O campo Código é obrigatório.', preco: 'O campo Preço deve ser um número.' });

    afirmarIgual('O campo Código é obrigatório.', dom.get('[data-erro-de="codigo"]').textContent, 'mostra a mensagem no campo');
    casos += 1;
    afirmarIgual(false, dom.get('[data-erro-de="codigo"]').hidden, 'e revela o parágrafo de erro');
    casos += 1;
    afirmarIgual('true', dom.get('#preco').atributos.get('aria-invalid'), 'marca aria-invalid no campo com erro');
    casos += 1;
    afirmarIgual(true, dom.get('#codigo').focado, 'foca o primeiro campo com erro');
    casos += 1;
    afirmarIgual(false, dom.get('#nome').classes.has('campo-invalido'), 'campos sem erro ficam limpos');
    casos += 1;

    mostrarErros({ campo_desconhecido: 'ignorado' });
    afirmarIgual(true, dom.get('[data-erro-de="codigo"]').hidden, 'novo conjunto de erros limpa o anterior');
    casos += 1;

    iniciarEdicao({
      id: 7,
      codigo: 'FRE-0001',
      nome: 'Pastilha de freio',
      fabricante: 'Bosch',
      categoria: 'Freios',
      aplicacao: 'Gol G5',
      preco: 89.9,
      quantidade: 0,
      estoque_minimo: 5,
      localizacao: 'A-03',
    });

    afirmarIgual(7, obterIdEmEdicao(), 'modo edição guarda o id');
    casos += 1;
    afirmarIgual('89,90', dom.get('#preco').value, 'preço volta ao campo com vírgula');
    casos += 1;
    afirmarIgual('0', dom.get('#quantidade').value, 'quantidade zero é preenchida (não vira vazio)');
    casos += 1;
    afirmarIgual('Editar peça #7', dom.get('#titulo-formulario').textContent, 'título muda para edição');
    casos += 1;
    afirmarIgual('Salvar alterações', dom.get('#botao-salvar').textContent, 'botão vira "Salvar alterações"');
    casos += 1;
    afirmarIgual(false, dom.get('#botao-cancelar').hidden, 'botão cancelar aparece');
    casos += 1;
    afirmarIgual(true, dom.get('#codigo').focado, 'foco vai para o primeiro campo');
    casos += 1;
    afirmarIgual('start', dom.get('#form-peca').rolou.block, 'rola até o formulário');
    casos += 1;

    limparFormulario();

    afirmarIgual(null, obterIdEmEdicao(), 'cancelar sai do modo edição');
    casos += 1;
    afirmarIgual('Nova peça', dom.get('#titulo-formulario').textContent, 'título volta a "Nova peça"');
    casos += 1;
    afirmarIgual('', dom.get('#codigo').value, 'campos são limpos');
    casos += 1;
    afirmarIgual(true, dom.get('#botao-cancelar').hidden, 'cancelar some de novo');
    casos += 1;

    definirEnvioEmAndamento(true);
    afirmarIgual(true, dom.get('#botao-salvar').disabled, 'envio em curso desabilita o botão');
    casos += 1;
    afirmarIgual('true', dom.get('#botao-salvar').atributos.get('aria-busy'), 'e marca aria-busy');
    casos += 1;
    definirEnvioEmAndamento(false);
    afirmarIgual(false, dom.get('#botao-salvar').disabled, 'terminado o envio o botão volta');
    casos += 1;
  } finally {
    delete globalThis.document;
  }

  return casos;
}
