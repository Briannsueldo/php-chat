<?php

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
/* use Slim\Psr7\Factory\ResponseFactory; */

class UsuarioController
{
    private UsuarioService $usuarioService;
    private ResponseFactory $responseFactory;
    private RequestValidator $requestValidator;

    public function __construct(UsuarioService $usuarioService, ResponseFactory $responseFactory, RequestValidator $requestValidator)
    {
        $this->usuarioService = $usuarioService;
        $this->responseFactory = $responseFactory;
        $this->requestValidator = $requestValidator;
    }

    public function registrar(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        try {
            $usuario = $this->usuarioService->registrar($data);

            return $this->responseFactory->success(
                $response,
                $usuario,
                201,
                'Usuario registrado correctamente'
            );
        } catch (InvalidArgumentException $e) {
            return $this->responseFactory->error(
                $response,
                400,
                $e->getMessage()
            );

        } catch (DomainException $e) {
            return $this->responseFactory->error(
                $response,
                409,
                $e->getMessage()
            );

        } catch (Throwable $e) {
            error_log((string) $e);

            return $this->responseFactory->error(
                $response,
                500,
                'Error interno del servidor'
            );
        }
    }

    public function login(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();
            $resultado = $this->usuarioService->login($data);

            return $this->responseFactory->success(
                $response,
                $resultado,
                200,
                'Inicio de sesión exitoso'
            );

        } catch (InvalidArgumentException $e) {
            return $this->responseFactory->error(
                $response,
                400,
                $e->getMessage()
            );

        } catch (RuntimeException $e) {
            return $this->responseFactory->error(
                $response,
                401,
                $e->getMessage()
            );

        } catch (Throwable $e) {
            error_log((string) $e);

            return $this->responseFactory->error(
                $response,
                500,
                'Error interno del servidor'
            );
        }
    }

    public function logout(Request $request, Response $response): Response
    {
        $usuarioId = $request->getAttribute('userId');

        if (!is_int($usuarioId)) {
            return $this->responseFactory->error(
                $response,
                401,
                'No autorizado'
            );
        }

        try {
            $this->usuarioService->logout($usuarioId);

            return $this->responseFactory->success(
                $response,
                null,
                200,
                'Sesion cerrada'
            );
        } catch (Throwable $e) {
            error_log((string) $e);

            return $this->responseFactory->error(
                $response,
                500,
                'Error interno del servidor'
            );
        }
    }

    public function obtenerPerfil(
        Request $request,
        Response $response,
        array $args
    ): Response {
        $usuarioAutenticadoId = $this->requestValidator->obtenerUsuarioAutentciado($request);

        if ($usuarioAutenticadoId === null) {
            return $this->responseFactory->error(
                $response,
                401,
                'No estas autenticado'
            );
        }

        $userId = $this->requestValidator->validarId($args['user_id'] ?? null);

        if ($userId === null) {
            return $this->responseFactory->error(
                $response,
                400,
                'Id invalido'
            );
        }

        try {
            $perfil = $this->usuarioService->obtenerPerfil($userId, $usuarioAutenticadoId);

            return $this->responseFactory->success(
                $response,
                $perfil,
                200,
                'Perfil obtenido'
            );
        } catch (DomainException $e) {
            return $this->responseFactory->error(
                $response,
                403,
                $e->getMessage()
            );
        } catch (OutOfBoundsException $e) {
            return $this->responseFactory->error(
                $response,
                404,
                $e->getMessage()
            );
        }
    }

    public function eliminar(
        Request $request,
        Response $response,
        array $args
    ): Response {

        $usuarioAutenticadoId = $this->requestValidator->obtenerUsuarioAutentciado($request);

        if ($usuarioAutenticadoId === null) {
            return $this->responseFactory->error(
                $response,
                401,
                'No estas autenticado'
            );
        }

        $userId = $this->requestValidator->validarId($args['user_id'] ?? null);

        if ($userId === null) {
            return $this->responseFactory->error(
                $response,
                400,
                'Id invalido'
            );
        }

        try {
            $this->usuarioService->eliminarUsuario(
                $userId,
                $usuarioAutenticadoId,
            );

            return $this->responseFactory->success(
                $response,
                null,
                200,
                'Usuario y datos vinculados eliminados'
            );
        } catch (DomainException $e) {
            return $this->responseFactory->error(
                $response,
                403,
                $e->getMessage()
            );
        } catch (OutOfBoundsException $e) {
            return $this->responseFactory->error(
                $response,
                404,
                $e->getMessage()
            );
        } catch (Throwable $e) {
            error_log((string) $e);

            return $this->responseFactory->error(
                $response,
                500,
                'Error interno del servidor'
            );
        }
    }
    public function editar(Request $request, Response $response, array $args): Response
    {
        $usuarioAutenticadoId = $this->requestValidator->obtenerUsuarioAutentciado($request);

        if ($usuarioAutenticadoId === null) {
            return $this->responseFactory->error(
                $response,
                401,
                'No estas autenticado'
            );
        }

        $userId = $this->requestValidator->validarId($args['user_id'] ?? null);

        if ($userId === null) {
            return $this->responseFactory->error(
                $response,
                400,
                'Id invalido'
            );
        }

        $data = $request->getParsedBody();

        if (!is_array($data)) {
            return $this->responseFactory->error(
                $response,
                400,
                'JSON invalido'
            );
        }

        try {
            $usuario = $this->usuarioService->editarUsuario(
                $userId,
                $usuarioAutenticadoId,
                $data
            );

            return $this->responseFactory->success(
                $response,
                $usuario,
                200,
                'Usuario actualizado'
            );
        } catch (InvalidArgumentException $e) {
            return $this->responseFactory->error(
                $response,
                400,
                $e->getMessage()
            );
        } catch (DomainException $e) {
            return $this->responseFactory->error(
                $response,
                403,
                $e->getMessage()
            );

        } catch (OutOfBoundsException $e) {
            return $this->responseFactory->error(
                $response,
                404,
                $e->getMessage()
            );

        } catch (Throwable $e) {
            error_log((string) $e);

            return $this->responseFactory->error(
                $response,
                500,
                'Error interno del servidor'
            );
        }
    }

    public function listar(Request $request, Response $response): Response
    {

        $params = $request->getQueryParams();
        $usuarioId = $request->getAttribute('userId');

        if (!is_int($usuarioId)) {
            $usuarioId = null;
        }

        try {
            $resultado = $this->usuarioService->listarUsuarios(
                $params['search'] ?? null,
                $params['order'] ?? null,
                $params['limit'] ?? null,
                $params['offset'] ?? null,
                $usuarioId
            );

            return $this->responseFactory->success(
                $response,
                $resultado,
                200,
                'Usuarios obtenidos'
            );
        } catch (InvalidArgumentException $e) {
            return $this->responseFactory->error(
                $response,
                400,
                $e->getMessage()
            );
        } catch (Throwable $e) {
            error_log((string) $e);

            return $this->responseFactory->error(
                $response,
                500,
                'Error interno del servidor'
            );
        }
    }
}