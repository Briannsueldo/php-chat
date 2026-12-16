<?php

use Psr\Http\Message\ResponseInterface as Response;

class ResponseFactory
{
    public function success(
        Response $response,
        mixed $data = null,
        int $status = 200,
        string $message = 'Operacion exitosa'
    ): Response {
        return $this->json($response, [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public function error(
        Response $response,
        int $status,
        string $message,
        ?array $errors = null
    ): Response {
        $body = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $body['errors'] = $errors;
        }

        return $this->json($response, $body, $status);
    }

    private function json(
        Response $response,
        array $body,
        int $status
    ): Response {
        $json = json_encode(
            $body,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($json === false) {
            $json = '{"success":false,"message":"Error al generar la respuesta"}';
            $status = 500;
        }

        $response->getBody()->write($json);

        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
}
