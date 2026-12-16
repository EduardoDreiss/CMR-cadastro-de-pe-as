# CRM de Peças Automotivas — CRUD didático (frontend + backend separados)

Projeto de estudo que implementa um CRUD completo (**C**reate, **R**ead, **U**pdate, **D**elete) de
**peças automotivas** para o estoque de uma autopeças: código (SKU), nome, fabricante, categoria,
aplicação (veículos compatíveis), localização na prateleira, preço, quantidade e estoque mínimo.

O objetivo é **pedagógico**: mostrar, com o mínimo de ferramentas possível, como um frontend e um backend
separados se comunicam por HTTP/JSON, e como organizar o código em camadas.

**Sem frameworks.** Nada de Laravel, Symfony, React, Vue, jQuery, Bootstrap, Composer ou npm.
Apenas Apache, PHP, JavaScript, HTML, CSS e Docker. (O `frontend/package.json` existe só para
declarar `type: module` e o script `npm test`; não há dependências para instalar.)

---

## 1. Stack e portas

| Camada        | Tecnologia                                 | Endereço                 |
| ------------- | ------------------------------------------ | ------------------------ |
| Frontend      | Apache `httpd:2.4-alpine` + HTML/CSS/JS    | http://localhost:8080    |
| Backend (API) | Apache + PHP 8.3 (imagem `php:8.3-apache`) | http://localhost:8081    |
| Banco         | SQLite via PDO (arquivo em volume Docker)  | interno ao backend       |

```
┌──────────────────────────┐        HTTP + JSON        ┌──────────────────────────┐
│  Navegador               │  fetch() + CORS           │  API PHP                 │
│  http://localhost:8080   │ ───────────────────────►  │  http://localhost:8081   │
│  HTML + CSS + JS (ESM)   │ ◄───────────────────────  │  Router → Controller →   │
└──────────────────────────┘        JSON / erros       │  Service → Repository    │
                                                       │  → PDO → SQLite          │
                                                       └──────────────────────────┘
```

Os dois containers são independentes: o frontend **não** executa PHP e a API **não** devolve HTML.
O único contrato entre eles é a API JSON documentada abaixo.

---

## 2. Como executar

Pré-requisitos: Docker e Docker Compose.

```bash
# na raiz do projeto
docker compose up --build (o terminal se torna dedicado e apresenta os logs)
ou
docker compose up --build -d (para rodar o servidor em segundo plano sem os logs e o terminal fica livre)
```

Aguarde o backend ficar `healthy` e acesse <http://localhost:8080>.

Para parar:

```bash
docker compose down          # mantém o banco (volume)
docker compose down -v       # apaga também o banco
```

Para ver logs:

```bash
docker compose logs -f backend
docker compose logs -f frontend
```

---

## 3. Estrutura do projeto

```
.
├── docker-compose.yml          # serviços da aplicação + perfis de teste
├── backend/
│   ├── Dockerfile              # php:8.3-apache + mod_rewrite
│   ├── bin/init-db.php         # cria as tabelas na subida do container
│   ├── database/schema.sql     # DDL do banco
│   ├── docker/
│   │   ├── apache-vhost.conf   # DocumentRoot -> public/
│   │   ├── php.ini
│   │   └── entrypoint.sh       # inicializa o banco e sobe o Apache
│   ├── public/
│   │   ├── index.php           # front controller (único arquivo acessível)
│   │   └── .htaccess           # encaminha tudo para index.php
│   ├── tests/                  # suítes sem PHPUnit, assertivas próprias
│   │   ├── unidade.php         # runner: sem rede e sem banco em arquivo
│   │   ├── rodar.php           # suíte HTTP contra o container
│   │   ├── contrato.php        # promessas de PecaRepository, rodadas 2×
│   │   ├── repositorioEmMemoria.php # dublê que prova o contrato sem SQL
│   │   ├── assertivas.php      # micro-runner (afirmar, afirmarIgual, capturar)
│   │   ├── http.php            # cliente HTTP mínimo (sem curl)
│   │   ├── apoioHttp.php       # pedido à API, código novo, peça descartável
│   │   ├── grupos/             # validação, resultado, rotas, serviço, erros, banco
│   │   └── casos/              # HTTP: crud, limites do preço e protocolo (CORS, 405, JSON)
│   └── src/
│       ├── autoload.php        # autoload PSR-4 sem Composer
│       ├── Bootstrap.php       # composition root (monta as dependências)
│       ├── Routes.php          # tabela de rotas da API
│       ├── Config/             # variáveis de ambiente
│       ├── Database/           # fábrica de conexão PDO
│       ├── Domain/             # Peca, ValidationResult, validador + interface
│       ├── Repository/         # interface + implementação PDO
│       ├── Service/            # regras de negócio (código único etc.)
│       ├── Controller/         # tradução HTTP <-> serviço
│       ├── Http/               # Request, Response, Router, Cors, ErrorHandler, Presenter
│       └── Exception/          # erros com semântica HTTP (sem JSON)
├── frontend/
│   ├── Dockerfile              # httpd:2.4-alpine
│   ├── package.json            # só metadados + script de teste (sem dependências)
│   ├── tests/                  # suíte do navegador, sem npm install
│   └── public/                 # index.html, css/ e js/ (ES Modules, sem bundler)
└── scripts/smoke-test.sh       # teste de fumaça do CRUD com curl
```

**Por que essa divisão?** Cada arquivo tem uma responsabilidade (SRP):

- `Domain/Peca` não conhece HTTP nem SQL; `PecaValidator` devolve um `ValidationResult` (dados + erros);
- `Controller` só converte HTTP em chamadas de serviço;
- `Service` aplica regras (validação, código único) e depende de `PecaRepository` e `PecaValidatorInterface`;
- `Repository` é uma interface; `PdoPecaRepository` é a implementação SQLite.
  Trocar banco = criar outra implementação e mudar uma linha do `Bootstrap`.
- `Http/ErrorHandler` é o único lugar que transforma exceções em JSON de erro;
- `Http/PecaPresenter` é o único lugar que define o formato de saída de uma peça (e converte centavos em reais).

---

## 4. API

Base: `http://localhost:8081`

| Método   | Rota          | Descrição          | Sucesso |
| -------- | ------------- | ------------------ | ------- |
| `GET`    | `/health`     | Verificação de saúde | `200` |
| `GET`    | `/pecas`      | Lista peças (ordem alfabética por nome, sem acento e sem caixa) | `200` |
| `GET`    | `/pecas/{id}` | Busca uma peça     | `200`   |
| `POST`   | `/pecas`      | Cadastra peça      | `201`   |
| `PUT`    | `/pecas/{id}` | Atualiza peça      | `200`   |
| `DELETE` | `/pecas/{id}` | Remove peça        | `204`   |

### Corpo de entrada (POST/PUT)

```json
{
  "codigo": "FLT-001",
  "nome": "Filtro de Óleo",
  "fabricante": "Bosch",
  "categoria": "Filtros",
  "aplicacao": "Gol G5 2008-2013; Fox 2010",
  "localizacao": "A-01",
  "preco": 89.90,
  "quantidade": 25,
  "estoque_minimo": 5
}
```

Todos os campos são obrigatórios. O `preco` aceita número JSON (`89.9`) ou texto (`"89,90"`, `"89.90"`).
`quantidade` e `estoque_minimo` aceitam inteiro JSON ou texto só com dígitos (`"25"`).

### Resposta de sucesso

```json
{
  "data": {
    "id": 1,
    "codigo": "FLT-001",
    "nome": "Filtro de Óleo",
    "fabricante": "Bosch",
    "categoria": "Filtros",
    "aplicacao": "Gol G5 2008-2013; Fox 2010",
    "localizacao": "A-01",
    "preco": 89.9,
    "quantidade": 25,
    "estoque_minimo": 5
  }
}
```

A listagem inclui `meta.total`. O `POST` devolve também o cabeçalho `Location: /pecas/{id}`.
O preço sai sempre como número em reais; um valor redondo como `100.00` viaja como `100` no JSON
(para o JavaScript é o mesmo número).

### Resposta de erro

```json
{
  "error": {
    "code": "validation_error",
    "message": "Existem campos inválidos na requisição.",
    "fields": {
      "preco": "O preço deve ser maior que zero."
    }
  }
}
```

Os códigos são `validation_error`, `not_found`, `route_not_found`, `method_not_allowed`,
`invalid_json`, `unsupported_media_type`, `codigo_conflict`, `integrity_conflict` e `internal_error`.

| Status | Quando acontece                                                   |
| ------ | ----------------------------------------------------------------- |
| `400`  | JSON malformado                                                   |
| `404`  | Rota ou peça inexistente                                          |
| `405`  | Método não permitido na rota (responde `Allow`)                   |
| `409`  | Código recusado pela restrição `UNIQUE` (corrida) ou outra restrição do banco |
| `415`  | Corpo enviado sem `Content-Type: application/json`                |
| `422`  | Validação de campos (inclusive código duplicado)                  |
| `500`  | Erro inesperado (detalhes apenas no log do container)             |

### Exemplos com curl

```bash
curl http://localhost:8081/pecas

curl -X POST http://localhost:8081/pecas \
  -H 'Content-Type: application/json' \
  -d '{"codigo":"FLT-001","nome":"Filtro de Oleo","fabricante":"Bosch","categoria":"Filtros","aplicacao":"Gol G5 2008-2013; Fox 2010","localizacao":"A-01","preco":"89,90","quantidade":25,"estoque_minimo":5}'

curl -X PUT http://localhost:8081/pecas/1 \
  -H 'Content-Type: application/json' \
  -d '{"codigo":"FLT-001","nome":"Filtro de Ar","fabricante":"Mann","categoria":"Filtros","aplicacao":"Fox 2010","localizacao":"A-02","preco":120.5,"quantidade":10,"estoque_minimo":2}'

curl -X DELETE http://localhost:8081/pecas/1
```

---

## 5. Regras de validação

| Campo            | Tipo    | Regra |
| ---------------- | ------- | ----- |
| `codigo`         | texto   | 3–20 caracteres; só `A-Z a-z 0-9 . _ -` (sem espaço) e ao menos uma letra ou dígito; aparado e convertido para **MAIÚSCULAS**; **único** |
| `nome`           | texto   | 3–100 caracteres; letras (com acento), dígitos, espaço e `. , - / ( ) ' ’ " + %`; começa com letra ou dígito; espaços repetidos viram um só |
| `fabricante`     | texto   | 2–60 caracteres, mesmas regras de caracteres do `nome` |
| `categoria`      | texto   | 3–40 caracteres, mesmas regras de caracteres do `nome` |
| `aplicacao`      | texto   | 3–120 caracteres, regras do `nome` mais `;` e `:` (ex.: `Gol G5 2008-2013; Fox 2010`) |
| `localizacao`    | texto   | 2–20 caracteres; só `A-Z a-z 0-9 espaço . _ -` e ao menos uma letra ou dígito |
| `preco`          | decimal | maior que zero e no máximo `999999,99`; até 2 casas decimais; guardado em **centavos** (inteiro) |
| `quantidade`     | inteiro | de 0 a 999999; rejeita fração, negativo e letras |
| `estoque_minimo` | inteiro | de 0 a 999999; mesma regra da `quantidade` |

Tipos errados (array, objeto, booleano) recebem uma mensagem coerente com o campo
("O preço deve ser um número.", "O nome deve ser um texto."), e não um "obrigatório" enganoso.

A validação existe **nos dois lados**, de propósito:

- no navegador (`js/validador.js`) para dar retorno rápido ao usuário;
- na API (`Domain/PecaValidator.php`), que é a **fonte da verdade**;
- e, como última barreira, no banco: `UNIQUE` no código e `CHECK` em preço, quantidade e estoque mínimo.

Nunca confie apenas na validação do frontend: qualquer pessoa pode chamar a API diretamente.

### CORS

Como o frontend (`:8080`) e a API (`:8081`) são origens diferentes, o navegador bloqueia as chamadas
`fetch` sem autorização. A classe `Http/Cors.php` responde com:

- `Access-Control-Allow-Origin` apenas para as origens listadas em `CORS_ALLOWED_ORIGINS`
  (padrão: `http://localhost:8080` e `http://127.0.0.1:8080`);
- `Vary: Origin` em todas as respostas, inclusive quando a origem é negada;
- resposta `204` para o *preflight* `OPTIONS`.

A classe `Http/Cors.php` não chama `header()`: devolve um mapa de cabeçalhos que o
`Bootstrap` anexa à `Response` (`withHeaders`). Assim a decisão fica testável,
separada do efeito de escrita na saída.

Para permitir outra origem, altere a variável no `docker-compose.yml` e recrie o backend:

```yaml
environment:
  CORS_ALLOWED_ORIGINS: "http://localhost:8080,http://localhost:3000"
```

O CORS é uma regra **do navegador**. `curl` e Postman ignoram esse bloqueio.

---

## 6. Banco de dados

SQLite foi escolhido para manter o projeto simples: não há terceiro container, senha ou usuário,
e o arquivo fica no volume Docker `backend-data` (`/var/lib/crud-pecas/pecas.sqlite`).
O acesso é feito exclusivamente com **PDO e prepared statements** (proteção contra SQL injection).

Tabela:

```sql
CREATE TABLE pecas (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    codigo          TEXT NOT NULL UNIQUE,
    nome            TEXT NOT NULL,
    fabricante      TEXT NOT NULL,
    categoria       TEXT NOT NULL,
    aplicacao       TEXT NOT NULL,
    localizacao     TEXT NOT NULL,
    preco_centavos  INTEGER NOT NULL CHECK (preco_centavos > 0),
    quantidade      INTEGER NOT NULL CHECK (quantidade >= 0),
    estoque_minimo  INTEGER NOT NULL CHECK (estoque_minimo >= 0),
    criado_em       TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
    atualizado_em   TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);
-- índices em nome e categoria
```

O preço fica em **centavos** (`INTEGER`) para fugir do erro de ponto flutuante (`0.07 * 100` vale
`7.000000000000001`): o validador converte com `round()` e o `PecaPresenter` devolve reais.

> Se você já tinha rodado a versão anterior (pessoas), o banco antigo ficou em outro volume
> (`pessoas.sqlite`); este projeto cria `pecas.sqlite` do zero.

Quer usar MySQL/MariaDB? Basta:

1. adicionar um serviço `mysql`/`mariadb` no `docker-compose.yml`;
2. criar uma `MysqlPecaRepository` implementando `Repository/PecaRepository`;
3. trocar a instância no método `pecaService()` de `src/Bootstrap.php`.

Nenhuma regra de negócio precisa mudar — é o benefício de depender da interface (DIP).

---

## 7. Testando

### 7.1 Suítes automatizadas (sem PHPUnit)

```bash
docker compose --profile testes run --rm unidade           # sem rede e sem banco em arquivo
docker compose --profile testes run --rm testes            # HTTP, contra o container no ar
docker compose --profile testes run --rm frontend-testes   # testes do navegador, sem instalar nada
```

Ou direto na máquina, se houver `php` e `node`:

```bash
php backend/tests/unidade.php                      # unidade + contrato
APP_URL=http://localhost:8081 php backend/tests/rodar.php
cd frontend && node tests/rodar.js                 # ou: bun tests/rodar.js
```

| Grupo | O que prova |
| ----- | ----------- |
| `validação` | limite mínimo e máximo de cada campo, caracteres inválidos, normalização do código, preço (vírgula, ponto, casas demais, zero, negativo, texto), quantidade fracionária/negativa, tipos errados |
| `resultado` | `ValidationResult` é imutável e preserva o primeiro erro do campo |
| `rotas` | `{id:int}` só casa com número, tipo desconhecido falha cedo, fábrica adia o controller |
| `serviço` | código único (inclusive em outra caixa), 404 antes de validar, atualizar sem trocar o próprio código, ordenação com acento |
| `erros` | 422/405/404/400/409/500, `fields`, `Allow`, `UNIQUE` do código e 23000 que não é o código |
| `banco` | `CHECK` de preço/quantidade/estoque mínimo, `NOT NULL`, índices, `preco_centavos` gravado como inteiro |
| `contrato` | as **mesmas** promessas passam no `PdoPecaRepository` e no dublê em memória (rodadas 2×) |

A suíte HTTP (`rodar.php`) cobre health, listagem, criação (201 + `Location`, código normalizado,
preço `"89,90"` → `89.9`), 422 por campo e por tipo errado, código repetido, busca, atualização,
exclusão (204 e 404 depois), limites do preço, rota inexistente, 405 com `Allow`, JSON quebrado,
`Content-Type` que não é JSON (415), id não numérico, CORS e `Content-Type`/`nosniff`. Cada teste
cria a própria peça com um código inédito e apaga no fim, então a suíte pode rodar num banco com dados.

O contrato é o motivo de existir o dublê: as duas implementações passam pelos mesmos casos,
o que transforma "respeita a interface" em algo verificado, e não apenas afirmado.

### 7.2 Teste de fumaça

Com a stack no ar:

```bash
./scripts/smoke-test.sh
```

O script verifica: health check, frontend, preflight CORS, cadastro (com preço `"89,90"`), código duplicado,
dados inválidos, listagem, busca, atualização, `404` ao atualizar/excluir id inexistente, `405` com `Allow`,
exclusão, `404` após exclusão e rota inexistente.

### 7.3 Checklist manual

1. cadastrar uma peça válida → aparece na tabela;
2. tentar um código repetido → mensagem no campo código;
3. editar → formulário entra em modo edição e salva com `PUT`;
4. excluir → confirmação e remoção da tabela;
5. recarregar a página → dados continuam lá (persistidos no volume);
6. clicar duas vezes em "Cadastrar" → botão desabilita e só um `POST` sai na aba Network;
7. cadastrar com preço `0`, quantidade `2,5` ou código com espaço → mensagem no campo certo.

---

## 8. Decisões didáticas

- **Autoload próprio** em vez de Composer: mostra o que o `spl_autoload_register` faz.
- **`public/index.php` como único ponto de entrada**: `src/` e `database/` não são acessíveis pela web
  (teste: `http://localhost:8081/src/Domain/Peca.php` devolve `404`).
- **ES Modules nativos** (`<script type="module">`): separação de arquivos sem bundler.
- **`textContent` em vez de `innerHTML`** ao montar a tabela: evita XSS.
- **Camadas explícitas** (Controller → Service → Repository): cada uma pode ser lida isoladamente.
- **Erros padronizados em JSON** com erros por campo, permitindo que o frontend destaque o input certo.
- **Sem container de injeção**: o `Bootstrap` monta o grafo de dependências à mão
  (~15 linhas) — mais fácil de ler do que uma biblioteca de DI em um projeto deste tamanho.
- **Rota com tipo** (`/pecas/{id:int}`): `GET /pecas/abc` responde `404` no roteador, sem abrir
  conexão nem consultar o banco. Tipo desconhecido (`{id:uuid}`) falha na inicialização, não em produção.
- **`Content-Type` sem caixa**: `Request::exigirJson()` usa `stripos`, então `Application/JSON`
  com `charset` funciona como o RFC 9110 manda (o valor do cabeçalho é *case-insensitive*).
- **Código duplicado convive com os outros erros**: se o `codigo` é válido mas já existe, o `422` traz
  `fields.codigo` junto com os demais campos inválidos — o usuário corrige tudo de uma vez.
  A comparação usa o código já normalizado (aparado e em maiúsculas), então `flt-001` colide com `FLT-001`.
- **`23000` interpretado com cuidado**: `ErrorHandler` só culpa o código quando a mensagem do driver
  cita `codigo` **e** `unique`/`duplicate`; qualquer outra violação de integridade (`CHECK`, `NOT NULL`)
  vira `409 integrity_conflict`, então nunca aparece como "código já cadastrado".
- **Dinheiro em centavos**: o preço é `INTEGER` no banco e só vira número em reais na saída da API.
- **Exceções de domínio sem HTTP**: `NotFoundException`/`ValidationException` estendem
  `RuntimeException`; só `HttpException` carrega status. O `ErrorHandler` é o único tradutor.
- **PDO preguiçoso**: `Bootstrap` passa uma fábrica de controller para o `Router`, então `/health`
  e rotas inexistentes respondem sem tocar no banco (rota errada não derruba a API se o banco cair).
- **No navegador**: trava de envio (clique duplo dispara um `POST` só) e `2xx` sem JSON vira
  `ApiError` em vez de `null`.

### Aderência ao SOLID

| Princípio | Onde aparece                                              |
| --------- | --------------------------------------------------------- |
| **SRP**   | `Controller` (HTTP ↔ serviço), `Service` (regras), `Repository` (SQL), `Http/ErrorHandler` (exceções → JSON), `Http/PecaPresenter` (entidade → contrato), `Routes` (tabela de rotas); no frontend, `ui/formulario.js`, `ui/tabela.js` e `ui/mensagens.js` |
| **OCP**   | `Router::map()` aceita qualquer verbo (novo verbo não exige editar o roteador); hierarquia de `Exception` extensível; `PecaRepository` aceita novas implementações |
| **LSP**   | `PecaRepository` tem duas implementações — `PdoPecaRepository` e o dublê `PecaRepositoryEmMemoria` — que passam no mesmo `tests/contrato.php` (incluindo ordenação e código único); `MethodNotAllowedException` só acrescenta dados ao contrato de `HttpException` |
| **ISP**   | `PecaValidatorInterface` expõe só `validar()`; `PecaRepository` expõe só as operações usadas pelo serviço — o dublê de teste implementa a interface inteira em ~80 linhas, sem stub vazio |
| **DIP**   | `Service` depende de `PecaValidatorInterface` + `PecaRepository`; `Cors` apenas **devolve** cabeçalhos (quem escreve é o `ResponseEmitter`); no frontend, o cliente da API recebe `baseUrl` e `fetchImpl`, o que permite injetar o `fetch` |

O `Bootstrap` é o **composition root**: único lugar que instancia implementações concretas.
`Config` é um adaptador de variáveis de ambiente usado apenas por ele e pelo script
`bin/init-db.php` — por isso é estático e não recebe interface.

Uma divergência conhecida em relação ao livro: o `ErrorHandler` monta o payload por `instanceof`
(`ValidationException` acrescenta `fields`, `MethodNotAllowedException` acrescenta `Allow`), então
um **novo** formato de erro exige editar o handler. No livro (cap. 10), `ErroHttp` já carrega
`campos` na classe base e `traduzir()` pergunta uma única vez. O comportamento atual está fixado
em `backend/tests/grupos/erros.php` — se o handler mudar, o teste avisa.

---

## 9. Limitações (importante)

- Projeto **didático**: não há autenticação, autorização, HTTPS, rate limit nem paginação.
- Os dados de exemplo (peças, preços, fabricantes) são fictícios; não há dados pessoais no sistema.
- `display_errors` está desligado no container; detalhes vão para `docker compose logs backend`.
- Não use em produção sem adicionar autenticação, HTTPS, backups e *hardening* do Apache/PHP.

---

## 10. Solução de problemas

| Sintoma                                 | Causa provável / solução                                     |
| --------------------------------------- | ------------------------------------------------------------ |
| `Não foi possível conectar ao servidor` | backend parado ou porta 8081 ocupada (`docker compose ps`)   |
| Erro de CORS no console                 | origem fora de `CORS_ALLOWED_ORIGINS`                        |
| Porta 8080/8081 em uso                  | altere o mapeamento no `docker-compose.yml` e `js/config.js` |
| Alterações não aparecem                 | rebuild: `docker compose up --build`                         |
| Quero começar com banco vazio           | `docker compose down -v && docker compose up --build`        |
