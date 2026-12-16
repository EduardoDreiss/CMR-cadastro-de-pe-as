import { ApiError, criarPecasApi } from '../../public/js/api.js';
import { afirmar, afirmarContem, afirmarIgual, capturar } from '../assertivas.js';

const BASE = 'http://api.teste';

/** Resposta mínima no formato do fetch; `json` ausente simula corpo não-JSON. */
function resposta(payload, status = 200) {
  return {
    ok: status >= 200 && status < 300,
    status,
    json: async () => {
      if (payload === undefined) {
        throw new SyntaxError('Unexpected token < in JSON at position 0');
      }

      return payload;
    },
  };
}

function apiCom(fetchImpl) {
  return criarPecasApi({ baseUrl: BASE, fetchImpl });
}

/**
 * O cliente HTTP: contrato de sucesso, de erro da API e de resposta quebrada.
 * fetch entra por parâmetro, então nada aqui abre socket.
 */
export async function testeApi() {
  let casos = 0;

  const lista = apiCom(async () => resposta({ data: [{ id: 1, codigo: 'FRE-1' }] }));
  afirmarIgual([{ id: 1, codigo: 'FRE-1' }], await lista.listar(), 'listar devolve o array de data');
  casos += 1;

  const detalhe = apiCom(async () => resposta({ data: { id: 7, codigo: 'IGN-2' } }));
  afirmarIgual({ id: 7, codigo: 'IGN-2' }, await detalhe.buscar(7), 'buscar devolve o objeto de data');
  casos += 1;

  let pedido;

  const criacao = apiCom(async (url, opcoes) => {
    pedido = { url, opcoes };

    return resposta({ data: { id: 7 } }, 201);
  });

  afirmarIgual({ id: 7 }, await criacao.criar({ codigo: 'FRE-1' }), 'criar devolve a peça gravada');
  casos += 1;
  afirmarIgual(`${BASE}/pecas`, pedido.url, 'criar chama POST /pecas');
  casos += 1;
  afirmarIgual('POST', pedido.opcoes.method, 'com o verbo POST');
  casos += 1;
  afirmarIgual('application/json', pedido.opcoes.headers['Content-Type'], 'e Content-Type JSON');
  casos += 1;
  afirmarIgual({ codigo: 'FRE-1' }, JSON.parse(pedido.opcoes.body), 'enviando os dados serializados');
  casos += 1;

  const remocao = apiCom(async () => resposta(undefined, 204));
  afirmarIgual(null, await remocao.remover(7), '204 devolve null em vez de tentar ler JSON');
  casos += 1;

  const validacao = apiCom(async () => resposta({
    error: {
      code: 'validation_error',
      message: 'Existem campos inválidos na requisição.',
      fields: { codigo: 'Já existe uma peça cadastrada com este código.' },
    },
  }, 422));

  const invalido = await capturar(() => validacao.criar({}));

  afirmar('erro da API vira ApiError', invalido instanceof ApiError, `recebi ${invalido?.constructor?.name}`);
  casos += 1;
  afirmarIgual(422, invalido.status, 'com o status HTTP');
  casos += 1;
  afirmarIgual(
    { codigo: 'Já existe uma peça cadastrada com este código.' },
    invalido.fields,
    'e os erros por campo, prontos para o formulário',
  );
  casos += 1;

  const conflito = apiCom(async () => resposta({
    error: {
      code: 'codigo_conflict',
      message: 'Já existe uma peça com este código.',
      fields: { codigo: 'Já existe uma peça cadastrada com este código.' },
    },
  }, 409));
  const duplicado = await capturar(() => conflito.criar({ codigo: 'FRE-1' }));

  afirmarIgual(409, duplicado.status, 'conflito de código vira ApiError 409');
  casos += 1;
  afirmarIgual(
    { codigo: 'Já existe uma peça cadastrada com este código.' },
    duplicado.fields,
    'com o erro no campo código',
  );
  casos += 1;

  const naoAchou = apiCom(async () => resposta({
    error: { code: 'not_found', message: 'Peça não encontrada.' },
  }, 404));
  const ausente = await capturar(() => naoAchou.buscar(99));

  afirmarIgual(404, ausente.status, 'peça inexistente vira ApiError 404');
  casos += 1;
  afirmarIgual('Peça não encontrada.', ausente.message, 'com a mensagem da API');
  casos += 1;
  afirmarIgual({}, ausente.fields, 'e sem erros por campo');
  casos += 1;

  let pedidoPut;
  const edicao = apiCom(async (url, opcoes) => {
    pedidoPut = { url, opcoes };

    return resposta({ data: { id: 7 } });
  });
  await edicao.atualizar(7, { preco: 89.9, quantidade: 3 });

  afirmarIgual(`${BASE}/pecas/7`, pedidoPut.url, 'atualizar chama PUT /pecas/{id}');
  casos += 1;
  afirmarIgual('PUT', pedidoPut.opcoes.method, 'com o verbo PUT');
  casos += 1;
  afirmarIgual({ preco: 89.9, quantidade: 3 }, JSON.parse(pedidoPut.opcoes.body), 'enviando números como números');
  casos += 1;

  let pedidoDelete;
  const exclusao = apiCom(async (url, opcoes) => {
    pedidoDelete = { url, opcoes };

    return resposta(undefined, 204);
  });
  await exclusao.remover(7);

  afirmarIgual(`${BASE}/pecas/7`, pedidoDelete.url, 'remover chama DELETE /pecas/{id}');
  casos += 1;
  afirmarIgual('DELETE', pedidoDelete.opcoes.method, 'com o verbo DELETE');
  casos += 1;

  const html = apiCom(async () => resposta(undefined, 200));
  const quebrada = await capturar(() => html.listar());

  afirmar('2xx sem JSON vira ApiError', quebrada instanceof ApiError, `recebi ${quebrada?.constructor?.name}`);
  casos += 1;
  afirmarIgual(200, quebrada.status, 'com o status recebido');
  casos += 1;
  afirmarContem('não é JSON', quebrada.message, 'e uma mensagem que explica o problema');
  casos += 1;

  const semCorpo = apiCom(async () => resposta(undefined, 500));
  const generico = await capturar(() => semCorpo.listar());

  afirmarIgual(500, generico.status, 'erro sem corpo JSON preserva o status');
  casos += 1;
  afirmarIgual('Erro inesperado (HTTP 500).', generico.message, 'e usa a mensagem genérica');
  casos += 1;

  const semRede = apiCom(async () => {
    throw new TypeError('fetch failed');
  });
  const offline = await capturar(() => semRede.listar());

  afirmarIgual(0, offline.status, 'falha de rede vira ApiError com status 0');
  casos += 1;
  afirmarContem('Não foi possível conectar', offline.message, 'com uma mensagem acionável');
  casos += 1;

  return casos;
}
