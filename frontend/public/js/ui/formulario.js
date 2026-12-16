import { precoParaCampo } from '../formato.js';

/**
 * Formulário de cadastro/edição de peças: leitura dos campos, erros por
 * campo e eventos de digitação. Consulta o DOM sob demanda (sem efeito
 * colateral no import).
 */

const NOMES_DOS_CAMPOS = [
  'codigo',
  'nome',
  'fabricante',
  'categoria',
  'aplicacao',
  'preco',
  'quantidade',
  'estoque_minimo',
  'localizacao',
];

function elemento(seletor) {
  return document.querySelector(seletor);
}

function campos() {
  return Object.fromEntries(
    NOMES_DOS_CAMPOS.map((nome) => [nome, elemento(`#${nome}`)]),
  );
}

/** Devolve os valores digitados, ainda como texto: quem valida e converte é o validador. */
export function obterDadosFormulario() {
  const entradas = campos();

  return Object.fromEntries(
    Object.entries(entradas).map(([nome, entrada]) => [nome, entrada.value]),
  );
}

export function obterIdEmEdicao() {
  const valor = elemento('#peca-id').value;

  return valor === '' ? null : Number(valor);
}

export function limparFormulario() {
  elemento('#form-peca').reset();
  elemento('#peca-id').value = '';
  limparErros();
  elemento('#titulo-formulario').textContent = 'Nova peça';
  elemento('#botao-salvar').textContent = 'Cadastrar peça';
  elemento('#botao-cancelar').hidden = true;
}

export function iniciarEdicao(peca) {
  const entradas = campos();

  elemento('#peca-id').value = String(peca.id);

  NOMES_DOS_CAMPOS.forEach((nome) => {
    entradas[nome].value = nome === 'preco' ? precoParaCampo(peca.preco) : String(peca[nome] ?? '');
  });

  limparErros();

  elemento('#titulo-formulario').textContent = `Editar peça #${peca.id}`;
  elemento('#botao-salvar').textContent = 'Salvar alterações';
  elemento('#botao-cancelar').hidden = false;

  // Quem pediu menos movimento no sistema não recebe rolagem animada.
  const reduzirMovimento = globalThis.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

  elemento('#form-peca').scrollIntoView({ behavior: reduzirMovimento ? 'auto' : 'smooth', block: 'start' });
  entradas.codigo.focus({ preventScroll: true });
}

export function mostrarErros(erros) {
  const entradas = campos();
  limparErros();
  let primeiroCampo = null;

  Object.entries(erros).forEach(([campo, mensagem]) => {
    const entrada = entradas[campo];
    const textoErro = document.querySelector(`[data-erro-de="${campo}"]`);

    if (textoErro) {
      textoErro.textContent = mensagem;
      textoErro.hidden = false;
    }

    if (entrada) {
      entrada.classList.add('campo-invalido');
      entrada.setAttribute('aria-invalid', 'true');
      primeiroCampo ??= entrada;
    }
  });

  primeiroCampo?.focus();
}

export function limparErros() {
  Object.values(campos()).forEach((entrada) => {
    entrada.classList.remove('campo-invalido');
    entrada.removeAttribute('aria-invalid');
  });

  document.querySelectorAll('[data-erro-de]').forEach((textoErro) => {
    textoErro.textContent = '';
    textoErro.hidden = true;
  });
}

export function aoSubmeter(handler) {
  elemento('#form-peca').addEventListener('submit', handler);
}

/**
 * Estado visual do envio: o botão desabilitado impede o clique duplo e o
 * aria-busy avisa a tecnologia assistiva que a requisição está em curso.
 */
export function definirEnvioEmAndamento(emAndamento) {
  const botao = elemento('#botao-salvar');

  botao.disabled = emAndamento;
  botao.setAttribute('aria-busy', String(emAndamento));
}

export function aoCancelarEdicao(handler) {
  elemento('#botao-cancelar').addEventListener('click', handler);
}

export function configurarEventosDeFormulario() {
  Object.entries(campos()).forEach(([nome, entrada]) => {
    entrada.addEventListener('input', () => limparErroCampo(nome));
  });
}

function limparErroCampo(campo) {
  const entrada = campos()[campo];
  const textoErro = document.querySelector(`[data-erro-de="${campo}"]`);

  entrada.classList.remove('campo-invalido');
  entrada.removeAttribute('aria-invalid');

  if (textoErro) {
    textoErro.textContent = '';
    textoErro.hidden = true;
  }
}
