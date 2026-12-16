<?php

class ChatRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function buscarEntreUsuarios(
        int $usuarioId,
        int $destinatarioId
    ): ?array {
        $sql = '
            SELECT id, esta_bloqueado
            FROM chat
            WHERE
                (creado_por = :creador1 AND usuario_id = :usuario1)
                OR
                (creado_por = :creador2 AND usuario_id = :usuario2)
            ORDER BY id DESC
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'creador1' => $usuarioId,
            'usuario1' => $destinatarioId,
            'creador2' => $destinatarioId,
            'usuario2' => $usuarioId,
        ]);

        $chat = $stmt->fetch(PDO::FETCH_ASSOC);

        return $chat === false ? null : $chat;
    }

    public function contarMensajes(int $chatId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM mensaje WHERE chat_id = :chat_id'
        );

        $stmt->execute(['chat_id' => $chatId]);

        return (int) $stmt->fetchColumn();
    }

    public function obtenerEmisorPrimerMensaje(int $chatId): ?int
    {
        $stmt = $this->pdo->prepare(
            'SELECT enviado_por
             FROM mensaje
             WHERE chat_id = :chat_id
             ORDER BY id ASC
             LIMIT 1'
        );

        $stmt->execute(['chat_id' => $chatId]);

        $emisorId = $stmt->fetchColumn();

        return $emisorId === false ? null : (int) $emisorId;
    }

    public function crearChat(
        int $creadorId,
        int $destinatarioId,
        string $nombre
    ): int {
        $sql = '
            INSERT INTO chat (
                creado_por,
                usuario_id,
                nombre,
                descripcion
            ) VALUES (
                :creado_por,
                :usuario_id,
                :nombre,
                :descripcion
            )
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'creado_por' => $creadorId,
            'usuario_id' => $destinatarioId,
            'nombre' => $nombre,
            'descripcion' => '',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function crearMensaje(
        int $chatId,
        int $emisorId,
        string $texto
    ): int {
        $sql = '
            INSERT INTO mensaje (chat_id, enviado_por, texto)
            VALUES (:chat_id, :enviado_por, :texto)
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'chat_id' => $chatId,
            'enviado_por' => $emisorId,
            'texto' => $texto,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function listarPorUsuario(int $usuarioId): array
    {
        $sql = '
            SELECT
                c.id,
                c.nombre,
                c.descripcion,
                c.esta_bloqueado,
                c.creado_por,
                c.usuario_id,
                c.color,

                otro.id AS otro_usuario_id,
                otro.username AS otro_usuario_username,
                otro.nombre AS otro_usuario_nombre,
                otro.is_admin AS otro_usuario_is_admin,

                m.id AS ultimo_mensaje_id,
                m.texto AS ultimo_mensaje_texto,
                m.enviado_por AS ultimo_mensaje_enviado_por,
                m.created_at AS ultimo_mensaje_fecha

            FROM chat c

            INNER JOIN usuario otro
                ON otro.id = CASE
                    WHEN c.creado_por = :usuario_case
                        THEN c.usuario_id
                    ELSE c.creado_por
                END
            
            LEFT JOIN mensaje m
                ON m.id = (
                    SELECT m2.id
                    FROM mensaje m2
                    WHERE m2.chat_id = c.id
                    ORDER BY m2.created_at DESC, m2.id DESC
                    LIMIT 1
                )
            
            WHERE c.creado_por = :usuario_creador
                OR c.usuario_id = :usuario_destinatario
            
            ORDER BY
                m.created_at DESC,
                m.id DESC,
                c.id DESC
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'usuario_case' => $usuarioId,
            'usuario_creador' => $usuarioId,
            'usuario_destinatario' => $usuarioId,
        ]);

        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $chats = [];

        foreach ($filas as $fila) {
            $ultimoMensaje = null;

            if ($fila['ultimo_mensaje_id'] !== null) {
                $ultimoMensaje = [
                    'id' => (int) $fila['ultimo_mensaje_id'],
                    'texto' => $fila['ultimo_mensaje_texto'],
                    'enviado_por' => (int) $fila['ultimo_mensaje_enviado_por'],
                    'created_at' => $fila['ultimo_mensaje_fecha'],
                ];
            }

            $chats[] = [
                'id' => (int) $fila['id'],
                'nombre' => $fila['nombre'],
                'descripcion' => $fila['descripcion'],
                'esta_bloqueado' => (bool) $fila['esta_bloqueado'],
                'creado_por' => (int) $fila['creado_por'],
                'usuario_id' => (int) $fila['usuario_id'],
                'color' => $fila['color'],
                'otro_usuario' => [
                    'id' => (int) $fila['otro_usuario_id'],
                    'username' => $fila['otro_usuario_username'],
                    'nombre' => $fila['otro_usuario_nombre'],
                    'is_admin' => (bool) $fila['otro_usuario_is_admin'],
                ],
                'ultimo_mensaje' => $ultimoMensaje,
            ];
        }

        return $chats;
    }

    public function buscarPorId(int $chatId): ?array
    {
        $sql = '
            SELECT id, creado_por, usuario_id, nombre, descripcion, esta_bloqueado, color
            FROM chat
            WHERE id = :id
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id'=> $chatId]);

        $chat = $stmt->fetch(PDO::FETCH_ASSOC);

        return $chat === false ? null : $chat;
    }

    public function actualizarChat(int $chatId, array $data): void
    {
        $camposPermitidos = [
            'nombre' => 'nombre',
            'descripcion' => 'descripcion',
            'color' => 'color',
            'esta_bloqueado' => 'esta_bloqueado',
        ];

        $set = [];
        $params = ['id' => $chatId];

        foreach ($data as $campo => $valor) {
            if (!isset($camposPermitidos[$campo])) {
                throw new InvalidArgumentException('No se puede modificar: {$campo}');
            }

            $set[] = $camposPermitidos[$campo] . ' = :' . $campo;
            $params[$campo] = $valor;
        }

        if (empty($set)) {
            throw new InvalidArgumentException('No hay campos a modificar');
        }

        $sql = 'UPDATE chat SET '
            . implode(', ', $set)
            . ' WHERE id = :id';
            
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

    }

    public function buscarHistorial(
        int $chatId,
        int $quantity,
        int $offset,
    ): array
    {
        $sql = '
            SELECT
                id,
                texto,
                created_at AS fecha_creacion,
                enviado_por
            FROM mensaje
            WHERE chat_id = :chat_id
            ORDER BY created_at DESC, id DESC
            LIMIT :quantity OFFSET :offset
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->bindValue(':chat_id', $chatId, PDO::PARAM_INT);
        $stmt->bindValue(':quantity', $quantity, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        $mensajes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $mensajes = array_reverse($mensajes);

        foreach ($mensajes as &$mensaje) {
            $mensaje['id'] = (int) $mensaje['id'];
            $mensaje['enviado_por'] = (int) $mensaje['enviado_por'];
        }

        return $mensajes;
    }
}