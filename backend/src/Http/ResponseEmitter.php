<?php

declare(strict_types=1);

namespace App\Http;

use JsonException;

final class ResponseEmitter
{
    public static function emit(Response $response): void
    {
        $status = $response->status;
        $headers = $response->headers;
        $json = null;

        // Serializa antes de enviar o status: se falhar, o cliente recebe 500
        // e não um "sucesso" com corpo vazio.
        if ($status !== 204) {
            try {
                $json = json_encode(
                    $response->body,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
                );
            } catch (JsonException $exception) {
                error_log('[api] Falha ao serializar resposta: ' . $exception->getMessage());
                $status = 500;
                $json = '{"error":{"code":"internal_error","message":"Erro interno do servidor."}}';
            }
        }

        http_response_code($status);
        header('X-Content-Type-Options: nosniff');

        foreach ($headers as $name => $value) {
            header($name . ': ' . $value);
        }

        if ($json !== null) {
            echo $json;
        }
    }
}
