<?php

class MensajeService
{
    public function __construct(
        private MensajeRepository $mensajeRepository,
        private UsuarioRepository $usuarioRepository
    ) {
    }

    public function eliminar(int $usuarioAutenticadoId, mixed $messageId): void
    {
        $messageId = filter_var(
            $messageId,
            FILTER_VALIDATE_INT,
        );

        if ($messageId === false || $messageId <= 0) {
            throw new InvalidArgumentException(
                'ID invalido'
            );
        }

        //

        $mensaje = $this->mensajeRepository->buscarPorId($messageId);

        if ($mensaje === null) {
            throw new OutOfBoundsException(    
                'El mensaje no existe'
            );
        }

        //

        $esAdmin = $this->usuarioRepository->esAdmin($usuarioAutenticadoId);
        $esAutor = $mensaje['enviado_por'] === $usuarioAutenticadoId;

        if (!$esAdmin && !$esAutor) {
            throw new DomainException(
                'No tienes permisos para eliminar este mensaje'
            );
        }

        $this->mensajeRepository->eliminar($messageId);
    }
}