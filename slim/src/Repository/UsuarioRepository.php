<?php

class UsuarioRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function buscarPorUsername(string $username): ?array
    {
        $sql = "SELECT id, username, nombre, es_publico, is_admin, password
                FROM usuario
                WHERE username = :username
                ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['username' => $username]);

        $usuario = $stmt->fetch();

        return $usuario ?: null;
    }
    public function existeUsuario(string $username): bool
    {
        $sql = "SELECT 1
                FROM usuario
                WHERE username = :username
                ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['username' => $username]);

        return $stmt->fetchColumn() !== false;
    }

    public function crear(string $username, string $nombre, string $passwordHash): array
    {
        $sql = "INSERT INTO usuario
                    (username, nombre, password, es_publico, is_admin)
                VALUES
                    (:username, :nombre, :password, 0, 0)
                ";

        try {
            $stmt = $this->pdo->prepare($sql);

            $stmt->execute([
                'username' => $username,
                'nombre' => $nombre,
                'password' => $passwordHash
            ]);
        } catch (PDOException $e) {
            throw new DomainException('El username ya esta registrado');
        }

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'username' => $username,
            'nombre' => $nombre,
            'es_publico' => false
        ];
    }

    public function buscarPorId(int $userId): ?array
    {
        $sql = '
            SELECT username, nombre, es_publico
            FROM usuario
            WHERE id = :id
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $userId]);

        $usuario = $stmt->fetch(PDO::FETCH_OBJ);

        if (!$usuario) {
            return null;
        }

        return [
            'username' => $usuario->username,
            'nombre' => $usuario->nombre,
            'es_publico' => (bool) $usuario->es_publico,
        ];
    }

    public function esAdmin(int $userId): bool
    {
        $sql = '
            SELECT is_admin
            FROM usuario
            WHERE id = :id
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $userId]);

        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        return $usuario !== false && (bool) $usuario['is_admin'];
    }

    public function actualizarUsuario(int $userId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT id FROM usuario WHERE id = :id'
        );

        $stmt->execute(['id' => $userId]);

        if ($stmt->fetch(PDO::FETCH_ASSOC) === false) {
            return false;
        }

        $camposPermitidos = [
            'nombre' => 'nombre',
            'password' => 'password',
            'es_publico' => 'es_publico',
        ];

        $set = [];
        $params = ['id' => $userId];

        foreach ($data as $campo => $valor) {
            if (!isset($camposPermitidos[$campo])) {
                throw new InvalidArgumentException("No se puede modificar: {$campo}");
            }

            $columna = $camposPermitidos[$campo];
            $set[] = "{$columna} = :{$campo}";
            $params[$campo] = $valor;
        }

        if (empty($set)) {
            throw new InvalidArgumentException("Campos vacios");
        }

        $sql = 'UPDATE usuario SET ' . implode(', ', $set) . ' WHERE id = :id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return true;
    }

    public function eliminarUsuario(int $userId): bool
    {
        $sql = "
            DELETE FROM usuario WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $userId]);

        return $stmt->rowCount() > 0;
    }

    public function listar(
        ?string $search,
        string $order,
        int $limit,
        int $offset,
        ?int $usuarioAutenticadoId,
        bool $soloPublicos,
        bool $incluirCantidadChats
    ): array {
        $condiciones = [];
        $parametros = [];

        if ($soloPublicos) {
            $condiciones[] = 'u.es_publico = 1';
        }

        if ($usuarioAutenticadoId !== null) {
            $condiciones[] = 'u.id <> :usuario_id';
            $parametros['usuario_id'] = $usuarioAutenticadoId;
        }

        if ($search !== null && $search !== '') {
            $condiciones[] = '
                (u.username LIKE :search_username
                OR u.nombre LIKE :search_nombre)
            ';

            $busqueda = '%' . $search . '%';
            $parametros['search_username'] = $busqueda;
            $parametros['search_nombre'] = $busqueda;
        }

        $where = $condiciones
            ? 'WHERE ' . implode(' AND ', $condiciones)
            : '';

        $direccion = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';

        $sql = '
            SELECT
                u.id,
                u.nombre,
                u.es_publico,
                u.is_admin
                ' . ($incluirCantidadChats ? ',
                    (
                        SELECT COUNT(*)
                        FROM chat c
                        WHERE c.creado_por = u.id
                           OR c.usuario_id = u.id
                    ) AS cantidad_chats
                ' : '') . '
            FROM usuario u
            ' . $where . '
            ORDER BY u.nombre ' . $direccion . ', u.id ASC
            LIMIT :limit OFFSET :offset
        ';

        $stmt = $this->pdo->prepare($sql);

        foreach ($parametros as $nombre => $valor) {
            $stmt->bindValue(':' . $nombre, $valor);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($usuarios as &$usuario) {
            $usuario['id'] = (int) $usuario['id'];
            $usuario['es_publico'] = (bool) $usuario['es_publico'];
            $usuario['is_admin'] = (bool) $usuario['is_admin'];

            if ($incluirCantidadChats) {
                $usuario['cantidad_chats'] = (int) $usuario['cantidad_chats'];
            }
        }
        
        unset($usuario);

        return $usuarios;
    }

    public function contarListado(
        ?string $search,
        ?int $usuarioAutenticadoId,
        bool $soloPublicos,
    ): int {
        $condiciones = [];
        $parametros = [];

        if ($soloPublicos) {
            $condiciones[] = 'es_publico = 1';
        }

        if ($usuarioAutenticadoId !== null) {
            $condiciones[] = 'id <> :usuario_id';
            $parametros['usuario_id'] = $usuarioAutenticadoId;
        }

        if ($search !== null && $search !== '') {
            $condiciones[] = '
                (username LIKE :search_username
                OR nombre LIKE :search_nombre)
            ';

            $busqueda = '%' . $search . '%';
            $parametros['search_username'] = $busqueda;
            $parametros['search_nombre'] = $busqueda;
        }

        $where = $condiciones
            ? 'WHERE ' . implode(' AND ', $condiciones)
            : '';
        
        $sql = "SELECT COUNT(*) FROM usuario $where";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);

        return (int) $stmt->fetchColumn();
    }

    // Metodos de sesion/auth

    public function guardarToken(int $usuarioId, string $token): void
    {
        $sql = "UPDATE usuario
                SET token = :token,
                    token_expired_at = DATE_ADD(NOW(), INTERVAL 5 MINUTE)
                WHERE id = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'token' => $token,
            'id' => $usuarioId
        ]);
    }

    public function renovarToken(string $token): ?int
    {
        $sql = "SELECT id
                FROM usuario
                WHERE token = :token AND token_expired_at > NOW()
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['token' => $token]);

        $usuarioId = $stmt->fetchColumn();

        if ($usuarioId === false) {
            return null;
        }

        $sql = "UPDATE usuario
                SET token_expired_at = DATE_ADD(NOW(), INTERVAL 5 MINUTE)
                WHERE id = :id
                    AND token = :token
                    AND token_expired_at > NOW()";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id' => $usuarioId,
            'token' => $token
        ]);

        /* if ($stmt->rowCount() !== 1) {
            return null;
        } */

        return (int) $usuarioId;
    }

    public function cerrarSesion(int $usuarioId): void
    {
        $sql = "UPDATE usuario
                SET token = NULL,
                    token_expired_at = NULL
                WHERE id = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $usuarioId]);
    }
}