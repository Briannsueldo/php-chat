<?php

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ChatController
{
    private ChatService $chatService;
    private ResponseFactory $responseFactory;
    private RequestValidator $requestValidator;

    public function __construct(
        ChatService $chatService,
        ResponseFactory $responseFactory,
        RequestValidator $requestValidator
    ) {
        $this->chatService = $chatService;
        $this->responseFactory = $responseFactory;
        $this->requestValidator = $requestValidator;
    }

    public function crear(Request $request, Response $response, array $args): Response
    {
        $usuarioAutenticadoId = $this->requestValidator->obtenerUsuarioAutentciado($request);

        if ($usuarioAutenticadoId === null) {
            return $this->responseFactory->error(
                $response,
                401,
                'No estás autenticado.'
            );
        }


        $destinatarioId = filter_var(
            $args['user_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($destinatarioId === false || $destinatarioId === null || $destinatarioId <= 0) {
            return $this->responseFactory->error(
                $response,
                400,
                'Id del destinatario invalido'
            );
        }

        $data = $request->getParsedBody();

        if (!is_array($data) || !isset($data['mensaje']) || !is_string($data['mensaje'])) {
            return $this->responseFactory->error(
                $response,
                400,
                'Campo de mensaje erroneo'
            );
        }

        try {
            $resultado = $this->chatService->enviarMensaje(
                $usuarioAutenticadoId,
                $destinatarioId,
                $data['mensaje']
            );

            return $this->responseFactory->success(
                $response,
                $resultado,
                201,
                'Mensaje enviado'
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
        $usuarioAutenticadoId = $this->requestValidator->obtenerUsuarioAutentciado($request);

        if ($usuarioAutenticadoId === null) {
            return $this->responseFactory->error(
                $response,
                401,
                'No estás autenticado.'
            );
        }

        try {
            $chats = $this->chatService->listarChats($usuarioAutenticadoId);

            return $this->responseFactory->success(
                $response,
                $chats,
                200,
                'Chats obtenidos'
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

    public function actualizar(Request $request, Response $response, array $args): Response
    {
        $usuarioAutenticadoId = $this->requestValidator->obtenerUsuarioAutentciado($request);

        if ($usuarioAutenticadoId === null) {
            return $this->responseFactory->error(
                $response,
                401,
                'No estás autenticado.'
            );
        }

        $otroUsuarioId = filter_var($args['user_id'] ?? null, FILTER_VALIDATE_INT);

        if ($otroUsuarioId === false || $otroUsuarioId === null || $otroUsuarioId <= 0) {
            return $this->responseFactory->error(
                $response,
                400,
                'ID del usuario erroneo'
            );
        }

        $data = $request->getParsedBody();

        if (!is_array($data)) {
            return $this->responseFactory->error(
                $response,
                400,
                'Solicitud invalida'
            );
        }

        try {
            $chat = $this->chatService->actualizarChat(
                $usuarioAutenticadoId,
                $otroUsuarioId,
                $data
            );

            return $this->responseFactory->success(
                $response,
                $chat,
                200,
                'Chat actualizado'
            );
        } catch (InvalidArgumentException $e) {
            return $this->responseFactory->error(
                $response,
                400,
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

    public function historia(Request $request, Response $response, array $args): Response
    {
        $usuarioAutenticadoId = $this->requestValidator->obtenerUsuarioAutentciado($request);

        if ($usuarioAutenticadoId === null) {
            return $this->responseFactory->error(
                $response,
                401,
                'No estás autenticado.'
            );
        }

        $quantity = filter_var(
            $args['quantity'] ?? 5,
            FILTER_VALIDATE_INT
        );

        if ($quantity === false || $quantity <= 0 || $quantity > 10) {
            return $this->responseFactory->error(
                $response,
                400,
                'Quanitity debe ser entre 1 y 10'
            );
        }

        $otroUsuarioId = $args['user_id'] ?? null;
        //$quantity = $args['quantity'] ?? 5;
        $params = $request->getQueryParams();
        $offset = $params['offset'] ?? 0;

        try {
            $mensajes = $this->chatService->buscarHistorial(
                $usuarioAutenticadoId,
                $otroUsuarioId,
                $quantity,
                $offset
            );

            return $this->responseFactory->success(
                $response,
                $mensajes,
                200,
                'Historial obtenido'
            );
        } catch (InvalidArgumentException $e) {
            return $this->responseFactory->error(
                $response,
                400,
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
}