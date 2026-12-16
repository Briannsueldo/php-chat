<?php

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class AuthMiddleware implements MiddlewareInterface
{
    private UsuarioRepository $usuarioRepository;
    private ResponseFactoryInterface $responseFactory;

    public function __construct(
        UsuarioRepository $usuarioRepository,
        ResponseFactoryInterface $responseFactory
    ) {
        $this->usuarioRepository = $usuarioRepository;
        $this->responseFactory = $responseFactory;
    }

    public function process(
        Request $request,
        RequestHandlerInterface $handler
    ): Response {
        $authorization = $request->getHeaderLine('Authorization');

        // Verificar el formato del encabezado Bearer.
        if (!preg_match('/^Bearer\s+(\S+)$/i', $authorization, $matches)) {
            return $this->unauthorized('Falta el token de autenticación.');
        }

        $token = $matches[1];

        // Validar el token y renovar su vencimiento.
        $userId = $this->usuarioRepository->renovarToken($token);

        if ($userId === null) {
            return $this->unauthorized(
                'El token es inválido o expiro'
            );
        }

        // Guardar el ID para que el controlador pueda utilizarlo.
        $request = $request->withAttribute('userId', $userId);

        return $handler->handle($request);
    }

    private function unauthorized(string $message): Response
    {
        $response = $this->responseFactory->createResponse(401);

        $response->getBody()->write(json_encode([
            'success' => false,
            'message' => $message,
        ]));

        return $response->withHeader(
            'Content-Type',
            'application/json'
        );
    }
}