-- Esquema do banco de dados (SQLite).
-- Executado por bin/init-db.php na subida do container; é idempotente.
-- O preço fica em centavos (INTEGER) para não depender de ponto flutuante.

CREATE TABLE IF NOT EXISTS pecas (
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

CREATE INDEX IF NOT EXISTS idx_pecas_nome ON pecas (nome);
CREATE INDEX IF NOT EXISTS idx_pecas_categoria ON pecas (categoria);
