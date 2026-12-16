<?php

class ChatService
{
    private ChatRepository $chatRepository;
    private UsuarioRepository $usuarioRepository;
    private PDO $pdo;

    public function __construct(
        ChatRepository $chatRepository,
        UsuarioRepository $usuarioRepository,
        PDO $pdo
    ) {
        $this->chatRepository = $chatRepository;
        $this->usuarioRepository = $usuarioRepository;
        $this->pdo = $pdo;
    }

    public function enviarMensaje(
        int $usuarioAutenticadoId,
        int $destinatarioId,
        string $mensaje
    ): array {

        if ($usuarioAutenticadoId === $destinatarioId) {
            throw new InvalidArgumentException(
                'No podes enviarte mensajes a vos mismo.'
            );
        }

        $longitud = mb_strlen($mensaje, 'UTF-8');

        if ($longitud < 1 || $longitud > 255) {
            throw new InvalidArgumentException('El mensaje debe tener entre 1 y 255 caracteres');
        }

        $this->pdo->beginTransaction();

        try {
            $destinatario = $this->usuarioRepository->buscarPorId($destinatarioId);

            if ($destinatario === null) {
                throw new OutOfBoundsException('El destinatario no existe');
            }

            $chat = $this->chatRepository->buscarEntreUsuarios(
                $usuarioAutenticadoId,
                $destinatarioId
            );

            if ($chat === null) {
                $chatId = $this->chatRepository->crearChat(
                    $usuarioAutenticadoId,
                    $destinatarioId,
                    $destinatario['nombre']
                );
            } else {
                $chatId = (int) $chat['id'];

                if ((int) $chat['esta_bloqueado'] === 1) {
                    throw new DomainException('Estas bloqueado en este chat');
                }

                $cantidadMensajes = $this->chatRepository->contarMensajes($chatId);

                if ($cantidadMensajes === 1) {
                    $primerEmisor = $this->chatRepository->obtenerEmisorPrimerMensaje($chatId);

                    if ($primerEmisor === $usuarioAutenticadoId) {
                        throw new DomainException('No podes enviar hasta que el destinatario responda');
                    }
                }
            }

            $mensajeId = $this->chatRepository->crearMensaje(
                $chatId,
                $usuarioAutenticadoId,
                $mensaje
            );

            $this->pdo->commit();

            return [
                'chat_id' => $chatId,
                'mensaje_id' => $mensajeId
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    public function listarChats(int $usuarioAutenticadoId): array
    {
        return $this->chatRepository->listarPorUsuario($usuarioAutenticadoId);
    }

    public function actualizarChat(
        int $usuarioAutenticadoId,
        int $otroUsuarioId,
        array $data
    ): array {
        if ($usuarioAutenticadoId === $otroUsuarioId) {
            throw new InvalidArgumentException(
                'No podes modificar tu mismo chat'
            );
        }

        $camposPermitidos = [
            'nombre',
            'descripcion',
            'color',
            'esta_bloqueado'
        ];

        if (empty($data)) {
            throw new InvalidArgumentException('Debes enviar al menos un campo');
        }

        $camposInvalidos = array_diff(
            array_keys($data),
            $camposPermitidos
        );

        if (!empty($camposInvalidos)) {
            throw new InvalidArgumentException(
                'Solo se puede modificar: nombre, descripcion, color y esta_bloqueado'
            );
        }

        if (array_key_exists('nombre', $data)) {
            $regex = '/^[\p{L}\p{N}]{3,15}$/u';
            if (
                !is_string($data['nombre']) ||
                !preg_match($regex, $data['nombre'])
            ) {
                throw new InvalidArgumentException('El nombre debe tener entre 3 y 15 letras o numeros, sin espacios');
            }
        }

        if (array_key_exists('descripcion', $data)) {
            $regex = '/^[\p{L}\p{N} ]{20,40}$/u';
            if (
                !is_string($data['descripcion']) ||
                ($data['descripcion'] !== '' && !preg_match($regex, $data['descripcion']))
            ) {
                throw new InvalidArgumentException('La descripcion debe estar vacia o tener entre 20 y 40 caracteres');
            }
        }

        if (array_key_exists('color', $data)) {
            $regex = '/^#[0-9a-fA-F]{6}$/';
            if (
                !is_string($data['color']) ||
                !preg_match($regex, $data['color'])
            ) {
                throw new InvalidArgumentException('El color tiene que ser en codigo hexadecimal');
            }
        }

        if (array_key_exists('esta_bloqueado', $data)) {
            if (!is_bool($data['esta_bloqueado'])) {
                throw new InvalidArgumentException('esta_bloqueado debe ser true o false');
            }
        }

        $chat = $this->chatRepository->buscarEntreUsuarios(
            $usuarioAutenticadoId,
            $otroUsuarioId
        );

        if ($chat === null) {
            throw new OutOfBoundsException('No existe chat entre estos usuarios');
        }

        if (
            (int) $chat['esta_bloqueado'] === 1 &&
            array_key_exists('esta_bloqueado', $data) &&
            $data['esta_bloqueado'] === false
        ) {
            throw new InvalidArgumentException('Un chat bloqueado no puede desbloquearse');
        }

        $this->chatRepository->actualizarChat(
            (int) $chat['id'],
            $data
        );

        return $this->chatRepository->buscarPorId((int) $chat['id']);
    }

    public function buscarHistorial(
        int $usuarioAutenticadoId,
        int $otroUsuarioId,
        int $quantity = 5,
        int $offset = 0
    ): array {
        $otroUsuarioId = filter_var(
            $otroUsuarioId,
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $quantity,
            FILTER_VALIDATE_INT
        );

        $offset = filter_var(
            $offset,
            FILTER_VALIDATE_INT
        );

        //
                
        if ($usuarioAutenticadoId === $otroUsuarioId) {
            throw new InvalidArgumentException(
                'No podes consultar tu propio historial'
                );
        }

        if ($otroUsuarioId === false || $otroUsuarioId <= 0) {
            throw new InvalidArgumentException(
                'ID secundario invalido
            ');
        }

        if ($quantity === false || $quantity < 1 || $quantity > 10) {
            throw new InvalidArgumentException(
                'Cantidad de mensajes admisibles entre 1 y 10'
            );
        }

        if ($offset === false || $offset < 0) {
            throw new InvalidArgumentException(
                'El offset tiene que ser positivo'
            );
        }

        //

        $chat = $this->chatRepository->buscarEntreUsuarios(
            $usuarioAutenticadoId,
            $otroUsuarioId
        );

        if ($chat === null) {
            throw new OutOfBoundsException(
                'No existe un chat entre los usuarios'
            );
        }

        return $this->chatRepository->buscarHistorial(
            (int) $chat['id'],
            $quantity,
            $offset
        );
    }
}