const CODIGO_MINIMO = 3;
const CODIGO_MAXIMO = 20;
const PRECO_MAXIMO = 999999.99;
const INTEIRO_MAXIMO = 999999;

// \p{M} aceita acentos decompostos (NFD); ’ é o apóstrofo tipográfico (D’Ávila).
const PADRAO_TEXTO = /^[\p{L}\p{N}][\p{L}\p{M}\p{N} .,\-/()'’"+%]*$/u;
const PADRAO_APLICACAO = /^[\p{L}\p{N}][\p{L}\p{M}\p{N} .,\-/()'’"+%;:]*$/u;
const PADRAO_CODIGO = /^[A-Za-z0-9._-]+$/;
const PADRAO_LOCALIZACAO = /^[A-Za-z0-9 ._-]+$/;
const TEM_LETRA_OU_DIGITO = /[A-Za-z0-9]/;

/**
 * Campos de texto: rótulo (usado nas mensagens), limites e padrão.
 * `normalizar` colapsa espaços repetidos; sem ele só há trim.
 */
const CAMPOS_TEXTO = {
  codigo: { rotulo: 'Código', minimo: CODIGO_MINIMO, maximo: CODIGO_MAXIMO, padrao: PADRAO_CODIGO, exigeAlfanumerico: true },
  nome: { rotulo: 'Nome', minimo: 3, maximo: 100, padrao: PADRAO_TEXTO, normalizar: true },
  fabricante: { rotulo: 'Fabricante', minimo: 2, maximo: 60, padrao: PADRAO_TEXTO, normalizar: true },
  categoria: { rotulo: 'Categoria', minimo: 3, maximo: 40, padrao: PADRAO_TEXTO, normalizar: true },
  aplicacao: { rotulo: 'Aplicação', minimo: 3, maximo: 120, padrao: PADRAO_APLICACAO, normalizar: true },
  localizacao: { rotulo: 'Localização', minimo: 2, maximo: 20, padrao: PADRAO_LOCALIZACAO, exigeAlfanumerico: true },
};

function limpar(valor, normalizar = false) {
  const texto = String(valor ?? '').trim();

  return normalizar ? texto.replace(/\s+/g, ' ') : texto;
}

function validarTexto(valor, { rotulo, minimo, maximo, padrao, exigeAlfanumerico = false }) {
  if (valor === '') {
    return `O campo ${rotulo} é obrigatório.`;
  }

  if (valor.length < minimo) {
    return `O campo ${rotulo} deve ter no mínimo ${minimo} caracteres.`;
  }

  if (valor.length > maximo) {
    return `O campo ${rotulo} deve ter no máximo ${maximo} caracteres.`;
  }

  if (!padrao.test(valor) || (exigeAlfanumerico && !TEM_LETRA_OU_DIGITO.test(valor))) {
    return `O campo ${rotulo} contém caracteres inválidos.`;
  }

  return null;
}

/**
 * Lê o preço digitado: aceita "89,90" ou "89.90".
 * Devolve { valor, casas } ou null quando não é um número simples
 * (separador de milhar como em "1.234,56" é recusado de propósito).
 */
function lerPreco(texto) {
  if (!/^-?\d+([.,]\d+)?$/.test(texto)) {
    return null;
  }

  const [, decimais = ''] = texto.split(/[.,]/);

  return { valor: Number(texto.replace(',', '.')), casas: decimais.length };
}

function validarPreco(valor) {
  const texto = String(valor ?? '').trim();

  if (texto === '') {
    return 'O campo Preço é obrigatório.';
  }

  const preco = lerPreco(texto);

  if (preco === null) {
    return 'O campo Preço deve ser um número.';
  }

  if (preco.valor <= 0) {
    return 'O campo Preço deve ser maior que zero.';
  }

  if (preco.valor > PRECO_MAXIMO) {
    return 'O campo Preço deve ser no máximo 999999,99.';
  }

  if (preco.casas > 2) {
    return 'O campo Preço deve ter no máximo 2 casas decimais.';
  }

  return null;
}

function validarInteiro(valor, rotulo) {
  const texto = String(valor ?? '').trim();

  if (texto === '') {
    return `O campo ${rotulo} é obrigatório.`;
  }

  // Fração ("1,5"), letras e notação científica caem aqui.
  if (!/^-?\d+$/.test(texto)) {
    return `O campo ${rotulo} deve ser um número inteiro.`;
  }

  const numero = Number(texto);

  if (numero < 0) {
    return `O campo ${rotulo} deve ser no mínimo 0.`;
  }

  if (numero > INTEIRO_MAXIMO) {
    return `O campo ${rotulo} deve ser no máximo ${INTEIRO_MAXIMO}.`;
  }

  return null;
}

/** Normaliza o texto de um campo como o backend faz (trim, espaços, código em maiúsculas). */
function textoNormalizado(campo, valor) {
  const texto = limpar(valor, CAMPOS_TEXTO[campo].normalizar);

  return campo === 'codigo' ? texto.toUpperCase() : texto;
}

/**
 * Valida o formulário no navegador.
 * Devolve um objeto { campo: mensagem } — o mesmo formato usado pela API.
 */
export function validarPeca(dados) {
  const erros = {};

  Object.entries(CAMPOS_TEXTO).forEach(([campo, regras]) => {
    const mensagem = validarTexto(textoNormalizado(campo, dados[campo]), regras);

    if (mensagem !== null) {
      erros[campo] = mensagem;
    }
  });

  const numericos = {
    preco: validarPreco(dados.preco),
    quantidade: validarInteiro(dados.quantidade, 'Quantidade'),
    estoque_minimo: validarInteiro(dados.estoque_minimo, 'Estoque mínimo'),
  };

  Object.entries(numericos).forEach(([campo, mensagem]) => {
    if (mensagem !== null) {
      erros[campo] = mensagem;
    }
  });

  return erros;
}

/**
 * Converte os textos do formulário (já validados) no JSON enviado à API:
 * textos normalizados e números de verdade (preço em reais, inteiros).
 */
export function prepararPeca(dados) {
  return {
    codigo: textoNormalizado('codigo', dados.codigo),
    nome: textoNormalizado('nome', dados.nome),
    fabricante: textoNormalizado('fabricante', dados.fabricante),
    categoria: textoNormalizado('categoria', dados.categoria),
    aplicacao: textoNormalizado('aplicacao', dados.aplicacao),
    localizacao: textoNormalizado('localizacao', dados.localizacao),
    preco: Number(String(dados.preco).trim().replace(',', '.')),
    quantidade: Number(String(dados.quantidade).trim()),
    estoque_minimo: Number(String(dados.estoque_minimo).trim()),
  };
}
