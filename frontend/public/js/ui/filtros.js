/**
 * Busca por texto (topbar) e filtro por status (select da listagem).
 * Só lê e escuta os controles; quem filtra a lista é estoque.js.
 */

export function obterFiltros() {
  return {
    busca: document.querySelector('#busca').value,
    status: document.querySelector('#filtro-status').value,
  };
}

export function aoFiltrar(handler) {
  document.querySelector('#busca').addEventListener('input', handler);
  document.querySelector('#filtro-status').addEventListener('change', handler);
}
