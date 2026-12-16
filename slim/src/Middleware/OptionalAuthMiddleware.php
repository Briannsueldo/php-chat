<?php

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class OptionalAuthMiddleware implements MiddlewareInterface
{
    private UsuarioRepository $usuarioRepository;

    public function __construct(UsuarioRepository $usuarioRepository){
        $this->usuarioRepository = $usuarioRepository;
    }

    public function process(
        Request $request,
        RequestHandlerInterface $handler
    ): Response {
        $authorization = trim(
            $request->getHeaderLine('Authorization')
        );

        // Sin token

        if ($authorization === '') {
            return $handler->handle($request);
        }

        // Token incorrecto

        $regexBearer = '/^Bearer\s+(\S+)$/i';

        if (!preg_match($regexBearer, $authorization, $matches)) {
            return $handler->handle($request);
        }

        $token = $matches[1];

        // Token invalido/expirado

        $userId = $this->usuarioRepository->renovarToken($token);

        if ($userId === null) {
            return $handler->handle($request);
        }

        // Token valido
        $request = $request->withAttribute('userId', $userId);

        return $handler->handle($request);
    }
}