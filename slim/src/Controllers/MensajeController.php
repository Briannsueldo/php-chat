<?php

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;


class MensajeController
{
    private MensajeService $mensajeService;
    private ResponseFactory $responseFactory;
    public function __construct(
        MensajeService $mensajeService,
        ResponseFactory $responseFactory
    ) {
        $this->mensajeService = $mensajeService;
        $this->responseFactory = $responseFactory;
    }

    public function eliminar(
        Request $request,
        Response $response,
        array $args
    ): Response {
        $usuarioId = $request->getAttribute('userId');

        if (!is_int($usuarioId)) {
            return $this->responseFactory->error(
                $response,
                401,
                'Debes iniciar sesion'
            );
        }

        $messageId = $args['message_id'] ?? null;

        try {
            $this->mensajeService->eliminar($usuarioId, $messageId);

            return $this->responseFactory->success(
                $response,
                null,
                200,
                'Mensaje eliminado'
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
        } catch (DomainException $e) {
            return $this->responseFactory->error(
                $response,
                403,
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