import { prepararPeca, validarPeca } from '../../public/js/validador.js';
import { afirmarIgual } from '../assertivas.js';

function dadosValidos(troca = {}) {
  return {
    codigo: 'fre-0001',
    nome: 'Pastilha de freio dianteira',
    fabricante: 'Bosch',
    categoria: 'Freios',
    aplicacao: 'Gol G5 1.0 2009-2013; Fox 1.0: linha 2010',
    preco: '89,90',
    quantidade: '15',
    estoque_minimo: '5',
    localizacao: 'A-03',
    ...troca,
  };
}

/**
 * Validação do formulário: mesmas regras e mesmas mensagens do backend.
 * Se as duas camadas divergirem, o usuário vê o erro só depois do POST.
 */
export function testeValidacao() {
  let casos = 0;

  function recusa(descricao, troca, campo, mensagem) {
    afirmarIgual({ [campo]: mensagem }, validarPeca(dadosValidos(troca)), `recusa ${descricao}`);
    casos += 1;
  }

  function aceita(descricao, troca) {
    afirmarIgual({}, validarPeca(dadosValidos(troca)), `aceita ${descricao}`);
    casos += 1;
  }

  aceita('os nove campos válidos', {});
  aceita('espaços repetidos e nas pontas nos textos', {
    nome: '  Pastilha   de  freio ',
    aplicacao: ' Gol\t G5 ; Fox ',
  });
  aceita('nome com acento, apóstrofo e símbolos permitidos', { nome: 'Filtro D’Ávila 5W-30 (1/2") +10%' });
  aceita('nome começando por dígito', { nome: '12V Bateria selada' });
  aceita('acento decomposto (NFD)', { nome: 'Vela de igniça\u0303o' });
  aceita('código no limite de 20 caracteres', { codigo: 'a'.repeat(20) });
  aceita('código com ponto, hífen e sublinhado', { codigo: 'ab.1_2-3' });
  aceita('preço com ponto', { preco: '89.90' });
  aceita('preço inteiro', { preco: '90' });
  aceita('preço máximo', { preco: '999999,99' });
  aceita('preço mínimo', { preco: '0,01' });
  aceita('quantidade e mínimo zero', { quantidade: '0', estoque_minimo: '0' });
  aceita('quantidade e mínimo no máximo', { quantidade: '999999', estoque_minimo: '999999' });

  // Obrigatórios
  [
    ['codigo', 'Código'], ['nome', 'Nome'], ['fabricante', 'Fabricante'], ['categoria', 'Categoria'],
    ['aplicacao', 'Aplicação'], ['localizacao', 'Localização'], ['preco', 'Preço'],
    ['quantidade', 'Quantidade'], ['estoque_minimo', 'Estoque mínimo'],
  ].forEach(([campo, rotulo]) => {
    recusa(`${campo} vazio`, { [campo]: '' }, campo, `O campo ${rotulo} é obrigatório.`);
    recusa(`${campo} só com espaços`, { [campo]: '   ' }, campo, `O campo ${rotulo} é obrigatório.`);
  });

  // Limites de texto: [campo, rótulo, mínimo, máximo]
  [
    ['codigo', 'Código', 3, 20], ['nome', 'Nome', 3, 100], ['fabricante', 'Fabricante', 2, 60],
    ['categoria', 'Categoria', 3, 40], ['aplicacao', 'Aplicação', 3, 120], ['localizacao', 'Localização', 2, 20],
  ].forEach(([campo, rotulo, minimo, maximo]) => {
    recusa(`${campo} abaixo do mínimo`, { [campo]: 'a'.repeat(minimo - 1) }, campo,
      `O campo ${rotulo} deve ter no mínimo ${minimo} caracteres.`);
    recusa(`${campo} acima do máximo`, { [campo]: 'a'.repeat(maximo + 1) }, campo,
      `O campo ${rotulo} deve ter no máximo ${maximo} caracteres.`);
    aceita(`${campo} no limite mínimo`, { [campo]: 'a'.repeat(minimo) });
    aceita(`${campo} no limite máximo`, { [campo]: 'a'.repeat(maximo) });
  });

  // Caracteres inválidos
  recusa('código com espaço', { codigo: 'FRE 01' }, 'codigo', 'O campo Código contém caracteres inválidos.');
  recusa('código com símbolo', { codigo: 'FRE@01' }, 'codigo', 'O campo Código contém caracteres inválidos.');
  recusa('código só com pontuação', { codigo: '...' }, 'codigo', 'O campo Código contém caracteres inválidos.');
  recusa('nome começando por símbolo', { nome: '-Pastilha' }, 'nome', 'O campo Nome contém caracteres inválidos.');
  recusa('nome com arroba', { nome: 'Peça@teste' }, 'nome', 'O campo Nome contém caracteres inválidos.');
  recusa('nome com ponto e vírgula', { nome: 'Peça; teste' }, 'nome', 'O campo Nome contém caracteres inválidos.');
  recusa('fabricante com sinal de igual', { fabricante: 'Bo=sch' }, 'fabricante', 'O campo Fabricante contém caracteres inválidos.');
  recusa('categoria com dois-pontos', { categoria: 'Freios: A' }, 'categoria', 'O campo Categoria contém caracteres inválidos.');
  recusa('aplicação com colchete', { aplicacao: 'Gol [G5]' }, 'aplicacao', 'O campo Aplicação contém caracteres inválidos.');
  recusa('localização com barra', { localizacao: 'A/03' }, 'localizacao', 'O campo Localização contém caracteres inválidos.');
  recusa('localização só com pontuação', { localizacao: '._' }, 'localizacao', 'O campo Localização contém caracteres inválidos.');

  // Preço
  recusa('preço com texto', { preco: 'abc' }, 'preco', 'O campo Preço deve ser um número.');
  recusa('preço com milhar', { preco: '1.234,56' }, 'preco', 'O campo Preço deve ser um número.');
  recusa('preço com símbolo de moeda', { preco: 'R$ 10' }, 'preco', 'O campo Preço deve ser um número.');
  recusa('preço zero', { preco: '0' }, 'preco', 'O campo Preço deve ser maior que zero.');
  recusa('preço zero com casas', { preco: '0,00' }, 'preco', 'O campo Preço deve ser maior que zero.');
  recusa('preço negativo', { preco: '-5' }, 'preco', 'O campo Preço deve ser maior que zero.');
  recusa('preço acima do máximo', { preco: '1000000' }, 'preco', 'O campo Preço deve ser no máximo 999999,99.');
  recusa('preço com três casas', { preco: '10,999' }, 'preco', 'O campo Preço deve ter no máximo 2 casas decimais.');
  recusa('preço com três casas e ponto', { preco: '0.001' }, 'preco', 'O campo Preço deve ter no máximo 2 casas decimais.');

  // Inteiros
  [['quantidade', 'Quantidade'], ['estoque_minimo', 'Estoque mínimo']].forEach(([campo, rotulo]) => {
    recusa(`${campo} fracionado`, { [campo]: '1,5' }, campo, `O campo ${rotulo} deve ser um número inteiro.`);
    recusa(`${campo} com ponto decimal`, { [campo]: '2.5' }, campo, `O campo ${rotulo} deve ser um número inteiro.`);
    recusa(`${campo} com letras`, { [campo]: '12a' }, campo, `O campo ${rotulo} deve ser um número inteiro.`);
    recusa(`${campo} em notação científica`, { [campo]: '1e3' }, campo, `O campo ${rotulo} deve ser um número inteiro.`);
    recusa(`${campo} negativo`, { [campo]: '-1' }, campo, `O campo ${rotulo} deve ser no mínimo 0.`);
    recusa(`${campo} acima do máximo`, { [campo]: '1000000' }, campo, `O campo ${rotulo} deve ser no máximo 999999.`);
  });

  const tudoErrado = validarPeca({});

  afirmarIgual(
    ['codigo', 'nome', 'fabricante', 'categoria', 'aplicacao', 'localizacao', 'preco', 'quantidade', 'estoque_minimo'],
    Object.keys(tudoErrado),
    'devolve um erro por campo, todos os nove',
  );
  casos += 1;

  // Conversão para o JSON da API
  afirmarIgual({
    codigo: 'FRE-0001',
    nome: 'Pastilha de freio dianteira',
    fabricante: 'Bosch',
    categoria: 'Freios',
    aplicacao: 'Gol G5 1.0 2009-2013; Fox 1.0: linha 2010',
    preco: 89.9,
    quantidade: 15,
    estoque_minimo: 5,
    localizacao: 'A-03',
  }, prepararPeca(dadosValidos({ codigo: ' fre-0001 ' })), 'envia código em maiúsculas e números como número');
  casos += 1;

  afirmarIgual(89.9, prepararPeca(dadosValidos({ preco: '89.90' })).preco, 'preço com ponto vira número');
  casos += 1;
  afirmarIgual('Pastilha de freio', prepararPeca(dadosValidos({ nome: '  Pastilha   de  freio ' })).nome, 'normaliza espaços do nome');
  casos += 1;
  afirmarIgual('number', typeof prepararPeca(dadosValidos()).quantidade, 'quantidade segue como inteiro numérico');
  casos += 1;

  return casos;
}
