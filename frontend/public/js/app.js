import { ApiError, pecasApi } from './api.js';
import { calcularIndicadores, filtrarPecas } from './estoque.js';
import { prepararPeca, validarPeca } from './validador.js';
import * as ui from './ui.js';

/**
 * Trava de envio: a validação roda no cliente, mas o envio é assíncrono,
 * e dois toques no botão (ou Enter repetido) disparariam dois POSTs.
 * Enquanto um envio está em curso, os seguintes são ignorados — não
 * enfileirados — e o botão fica desabilitado para o usuário ver o estado.
 */
let enviando = false;

/** Lista completa vinda da API; busca e filtro trabalham em cima dela, no cliente. */
let pecas = [];

const acoesDaTabela = { aoEditar: iniciarEdicao, aoRemover: excluirPeca };

function tratarErro(erro, mensagemPadrao) {
  if (erro instanceof ApiError) {
    ui.mostrarErros(erro.fields);
    ui.exibirMensagem(erro.message, 'erro');
    return;
  }

  console.error(erro);
  ui.exibirMensagem(mensagemPadrao, 'erro');
}

/** Redesenha indicadores e tabela a partir da lista em memória e dos filtros atuais. */
function atualizarTela() {
  ui.renderizarIndicadores(calcularIndicadores(pecas));
  ui.renderizarTabela(filtrarPecas(pecas, ui.obterFiltros()), acoesDaTabela, pecas.length);
}

async function carregarPecas() {
  ui.exibirCarregando();

  try {
    pecas = await pecasApi.listar();
  } catch (erro) {
    pecas = [];
    tratarErro(erro, 'Não foi possível carregar as peças.');
  }

  atualizarTela();
}

async function iniciarEdicao(id) {
  try {
    const peca = await pecasApi.buscar(id);
    ui.iniciarEdicao(peca);
    ui.exibirMensagem(`Editando a peça ${peca.codigo} - ${peca.nome}.`, 'info');
  } catch (erro) {
    tratarErro(erro, 'Não foi possível carregar a peça.');

    // 404: a peça foi excluída em outro lugar; atualiza a lista para não manter a linha velha.
    if (erro instanceof ApiError && erro.status === 404) {
      await carregarPecas();
    }
  }
}

async function salvar(evento) {
  evento.preventDefault();

  if (enviando) {
    return;
  }

  const dadosDigitados = ui.obterDadosFormulario();
  const erros = validarPeca(dadosDigitados);

  if (Object.keys(erros).length > 0) {
    ui.mostrarErros(erros);
    ui.exibirMensagem('Revise os campos destacados antes de enviar.', 'erro');
    return;
  }

  ui.limparErros();
  const dados = prepararPeca(dadosDigitados);
  const id = ui.obterIdEmEdicao();

  enviando = true;
  ui.definirEnvioEmAndamento(true);

  try {
    if (id === null) {
      await pecasApi.criar(dados);
      ui.exibirMensagem('Peça cadastrada com sucesso.', 'sucesso');
    } else {
      await pecasApi.atualizar(id, dados);
      ui.exibirMensagem('Peça atualizada com sucesso.', 'sucesso');
    }

    ui.limparFormulario();
    await carregarPecas();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível salvar a peça.');

    // 404 ao editar: o registro foi excluído por outra pessoa. Sai do modo edição e atualiza a lista.
    if (erro instanceof ApiError && erro.status === 404) {
      ui.limparFormulario();
      await carregarPecas();
    }
  } finally {
    enviando = false;
    ui.definirEnvioEmAndamento(false);
  }
}

async function excluirPeca(peca) {
  const confirmado = window.confirm(`Excluir a peça "${peca.nome}" (${peca.codigo})?`);

  if (!confirmado) {
    return;
  }

  try {
    await pecasApi.remover(peca.id);

    if (ui.obterIdEmEdicao() === peca.id) {
      ui.limparFormulario();
    }

    ui.exibirMensagem('Peça excluída com sucesso.', 'sucesso');
    await carregarPecas();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível excluir a peça.');

    // 404: já foi removida em outro lugar; atualiza a lista para não manter a linha velha.
    if (erro instanceof ApiError && erro.status === 404) {
      await carregarPecas();
    }
  }
}

function iniciar() {
  ui.aoSubmeter(salvar);
  ui.aoCancelarEdicao(() => {
    ui.limparFormulario();
    ui.exibirMensagem('Edição cancelada.', 'info');
  });
  ui.aoFiltrar(atualizarTela);
  ui.configurarEventosDeFormulario();
  carregarPecas();
}

iniciar();
