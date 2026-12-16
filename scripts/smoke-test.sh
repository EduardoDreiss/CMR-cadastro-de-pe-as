#!/usr/bin/env bash
#
# Teste de fumaça (smoke test) do CRUD de peças automotivas, sem depender de jq.
# Uso: ./scripts/smoke-test.sh
# Variáveis opcionais: API_URL (padrão http://localhost:8081),
#                      FRONTEND_URL (padrão http://localhost:8080)

set -euo pipefail

API_URL="${API_URL:-http://localhost:8081}"
FRONTEND_URL="${FRONTEND_URL:-http://localhost:8080}"

falhas=0

verificar_status() {
  local descricao="$1" esperado="$2" obtido="$3"

  if [ "$obtido" = "$esperado" ]; then
    printf '  [OK]   %s (HTTP %s)\n' "$descricao" "$obtido"
  else
    printf '  [FALHA] %s: esperado HTTP %s, obtido %s\n' "$descricao" "$esperado" "$obtido"
    falhas=$((falhas + 1))
  fi
}

gerar_codigo() {
  # Código único por execução (máx. 20 caracteres): SMK- + 10 dígitos.
  printf 'SMK-%05d%05d' "$RANDOM" "$RANDOM"
}

status_http() {
  curl -s -o /dev/null -w '%{http_code}' "$@"
}

echo "== 1. Health check da API =="
status=$(status_http "$API_URL/health")
verificar_status 'GET /health' '200' "$status"

echo "== 2. Frontend servido pelo Apache =="
status=$(status_http "$FRONTEND_URL/")
verificar_status 'GET / (frontend)' '200' "$status"

echo "== 3. CORS no preflight =="
cabecalho=$(curl -s -o /dev/null -D - -X OPTIONS "$API_URL/pecas" \
  -H 'Origin: http://localhost:8080' \
  -H 'Access-Control-Request-Method: POST' | tr -d '\r' | grep -i '^access-control-allow-origin:' || true)
verificar_status 'Header Access-Control-Allow-Origin' \
  'access-control-allow-origin: http://localhost:8080' \
  "$(echo "$cabecalho" | tr '[:upper:]' '[:lower:]')"

echo "== 4. Cadastro (POST) =="
codigo=$(gerar_codigo)
payload=$(printf '{"codigo":"%s","nome":"Filtro de Oleo","fabricante":"Bosch","categoria":"Filtros","aplicacao":"Gol G5 2008-2013; Fox 2010","localizacao":"A-01","preco":"89,90","quantidade":25,"estoque_minimo":5}' "$codigo")

resposta=$(curl -s -w '\n%{http_code}' -X POST "$API_URL/pecas" \
  -H 'Content-Type: application/json' -d "$payload")
status=$(echo "$resposta" | tail -n 1)
corpo=$(echo "$resposta" | sed '$d')
verificar_status 'POST /pecas' '201' "$status"

id=$(printf '%s' "$corpo" | sed -n 's/.*"id":\([0-9]*\).*/\1/p')
if [ -n "$id" ]; then
  echo "  [OK]   id retornado: $id"
else
  echo "  [FALHA] resposta sem id: $corpo"
  falhas=$((falhas + 1))
  exit 1
fi

if printf '%s' "$corpo" | grep -q '"preco":89.9'; then
  echo '  [OK]   preço "89,90" devolvido como número em reais (89.9)'
else
  echo "  [FALHA] preço inesperado: $corpo"
  falhas=$((falhas + 1))
fi

echo "== 5. Código duplicado deve ser rejeitado =="
status=$(status_http -X POST "$API_URL/pecas" -H 'Content-Type: application/json' -d "$payload")
verificar_status 'POST /pecas (código repetido)' '422' "$status"

echo "== 6. Dados inválidos devem ser rejeitados =="
status=$(status_http -X POST "$API_URL/pecas" -H 'Content-Type: application/json' \
  -d '{"codigo":"AB","nome":"Pastilha","fabricante":"Fras-le","categoria":"Freios","aplicacao":"Uno","localizacao":"B-02","preco":0,"quantidade":1,"estoque_minimo":1}')
verificar_status 'POST /pecas (código curto e preço zero)' '422' "$status"

status=$(status_http -X POST "$API_URL/pecas" -H 'Content-Type: application/json' \
  -d "$(printf '{"codigo":"%s","nome":"Pastilha","fabricante":"Fras-le","categoria":"Freios","aplicacao":"Uno","localizacao":"B-02","preco":10,"quantidade":2.5,"estoque_minimo":-1}' "$(gerar_codigo)")")
verificar_status 'POST /pecas (quantidade fracionária e estoque negativo)' '422' "$status"

echo "== 7. Listagem e busca (GET) =="
status=$(status_http "$API_URL/pecas")
verificar_status 'GET /pecas' '200' "$status"

status=$(status_http "$API_URL/pecas/$id")
verificar_status "GET /pecas/$id" '200' "$status"

echo "== 8. Atualização (PUT) =="
atualizado=$(printf '{"codigo":"%s","nome":"Filtro de Ar Condicionado","fabricante":"Bosch","categoria":"Filtros","aplicacao":"Gol G5 2008-2013; Fox 2010","localizacao":"A-01","preco":120.5,"quantidade":10,"estoque_minimo":5}' "$codigo")
resposta=$(curl -s -w '\n%{http_code}' -X PUT "$API_URL/pecas/$id" \
  -H 'Content-Type: application/json' -d "$atualizado")
status=$(echo "$resposta" | tail -n 1)
corpo=$(echo "$resposta" | sed '$d')
verificar_status "PUT /pecas/$id" '200' "$status"

if printf '%s' "$corpo" | grep -q 'Filtro de Ar Condicionado'; then
  echo '  [OK]   nome atualizado na resposta'
else
  echo "  [FALHA] nome não atualizado: $corpo"
  falhas=$((falhas + 1))
fi

status=$(status_http -X PUT "$API_URL/pecas/$id" \
  -H 'Content-Type: application/json' -d "$atualizado")
verificar_status "PUT /pecas/$id (mesmos dados)" '200' "$status"

status=$(status_http -X PUT "$API_URL/pecas/999999" \
  -H 'Content-Type: application/json' -d "$atualizado")
verificar_status 'PUT /pecas/999999 (id inexistente)' '404' "$status"

echo "== 9. Remoção (DELETE) =="
status=$(status_http -X DELETE "$API_URL/pecas/$id")
verificar_status "DELETE /pecas/$id" '204' "$status"

status=$(status_http -X DELETE "$API_URL/pecas/$id")
verificar_status "DELETE /pecas/$id (já removida)" '404' "$status"

status=$(status_http "$API_URL/pecas/$id")
verificar_status "GET /pecas/$id após exclusão" '404' "$status"

echo "== 10. Método não permitido (405 + Allow) =="
cabecalhos=$(curl -s -o /dev/null -D - -X PATCH "$API_URL/pecas" \
  -H 'Content-Type: application/json' -d '{}' | tr -d '\r')
status=$(printf '%s\n' "$cabecalhos" | head -n 1 | awk '{print $2}')
verificar_status 'PATCH /pecas' '405' "$status"

allow=$(printf '%s\n' "$cabecalhos" | grep -i '^allow:' | sed 's/^[Aa]llow: *//' || true)
if printf '%s' "$allow" | grep -q 'GET' && printf '%s' "$allow" | grep -q 'POST'; then
  echo "  [OK]   cabeçalho Allow: $allow"
else
  echo "  [FALHA] cabeçalho Allow ausente ou incompleto: $allow"
  falhas=$((falhas + 1))
fi

echo "== 11. Rota inexistente =="
status=$(status_http "$API_URL/nao-existe")
verificar_status 'GET /nao-existe' '404' "$status"

if [ "$falhas" -gt 0 ]; then
  echo
  echo "Resultado: $falhas verificação(ões) com falha."
  exit 1
fi

echo
echo "Resultado: todas as verificações passaram."
