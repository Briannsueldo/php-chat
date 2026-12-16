<?php

class UsuarioService
{
    private UsuarioRepository $usuarioRepository;

    public function __construct(UsuarioRepository $usuarioRepository)
    {
        $this->usuarioRepository = $usuarioRepository;
    }

    public function registrar(array $data): array
    {
        $regexPassword = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9\s])\S{8,15}$/';
        $regexUsername = '/^@[a-zA-Z0-9]{4,11}$/D';
        $regexNombre = '/^[\p{L} ]{2,50}$/u';

        $username = $data['username'] ?? null;
        $password = $data['password'] ?? null;
        $nombre = $data['nombre'] ?? null;

        if (
            !is_string($username) ||
            !is_string($password) ||
            !is_string($nombre)
        ) {
            throw new InvalidArgumentException('username, password y nombre son obligatorios');
        }

        if (!preg_match($regexUsername, $username)) {
            throw new InvalidArgumentException('username invalido');
        }

        if (!preg_match($regexPassword, $password)) {
            throw new InvalidArgumentException('password invalida');
        }

        $longitud = preg_match_all('/./us', $nombre);

        if ($longitud === false || !preg_match($regexNombre, $nombre)) {
            throw new InvalidArgumentException('nombre invalido');
        }

        if ($this->usuarioRepository->existeUsuario($username)) {
            throw new DomainException('Username ya esta registrado');
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        return $this->usuarioRepository->crear(
            $username,
            $nombre,
            $passwordHash
        );
    }

    public function login(array $data): array
    {
        $username = $data['username'] ?? null;
        $password = $data['password'] ?? null;

        if (
            !is_string($username) ||
            !is_string($password) ||
            $username === '' ||
            $password === ''
        ) {
            throw new InvalidArgumentException('Ingresar username y password');
        }

        $usuario = $this->usuarioRepository->buscarPorUsername($username);

        if ($usuario === null || !password_verify($password, $usuario['password'])) {
            throw new RuntimeException('Username o password incorrectos');
        }

        $token = bin2hex(random_bytes(32));

        $this->usuarioRepository->guardarToken(
            (int) $usuario['id'],
            $token
        );

        return [
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 300,
            'id' => $usuario['id'],
            'username' => $usuario['username'],
            'nombre' => $usuario['nombre'],
            'es_publico' => (bool) ($usuario['es_publico'] ?? false),
            'is_admin' => (bool) ($usuario['is_admin'] ?? false),
        ];
    }

    public function logout(int $usuarioId): void
    {
        $this->usuarioRepository->cerrarSesion($usuarioId);
    }

    //

    public function obtenerPerfil(
        int $userId,
        int $usuarioAutenticadoId
    ): array {
        $autenticado = $userId === $usuarioAutenticadoId;

        if (
            !$autenticado
            && !$this->usuarioRepository->esAdmin($usuarioAutenticadoId)
        ) {
            throw new DomainException('No tenes permiso para consultar este perfil');
        }

        $perfil = $this->usuarioRepository->buscarPorId($userId);

        if ($perfil === null) {
            throw new OutOfBoundsException('El usuario no existe');
        }

        return $perfil;
    }

    public function editarUsuario(
        int $userId,
        int $usuarioAutenticadoId,
        array $data
    ): array {
        
        $regexPassword = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9\s])\S{8,15}$/';
        $regexNombre = '/^[\p{L} ]{2,50}$/u';

        if ($userId !== $usuarioAutenticadoId && !$this->usuarioRepository->esAdmin($usuarioAutenticadoId)) {
            throw new DomainException('No tenés permiso para editar este usuario.');
        }

        $camposPermitidos = ['nombre', 'password', 'es_publico'];

        if (empty($data)) {
            throw new InvalidArgumentException('Sin campos a modificar');
        }

        $camposRecibidos = array_keys($data);
        $camposInvalidos = array_diff(
            $camposRecibidos,
            $camposPermitidos
        );

        if (!empty($camposInvalidos)) {
            throw new InvalidArgumentException('
                Solo se pueden modificar nombre, password y es_publico
            ');
        }

        $datosActualizados = [];

        if (array_key_exists('nombre', $data)) {
            $nombre = $data['nombre'];        
            if (!preg_match($regexNombre, $nombre)) {
                throw new InvalidArgumentException('Nombre invalido');
            }
            $datosActualizados['nombre'] = $nombre;
        }

        if (array_key_exists('password', $data)) {
            $password = $data['password'];
            if (!preg_match($regexPassword, $password)) {
                throw new InvalidArgumentException('Password invalida');
            }
            //$datosActualizados['password'] = $password;
            $datosActualizados['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if (array_key_exists('es_publico', $data)) {
            $esPublico = $data['es_publico'];
            if (!is_bool($esPublico)) {
                throw new InvalidArgumentException('es_publico debe ser true o false');
            }
            $datosActualizados['es_publico'] = (int) $esPublico;
        }

        $actualizado = $this->usuarioRepository->actualizarUsuario(
            $userId,
            $datosActualizados
        );

        if (!$actualizado) {
            throw new OutOfBoundsException('El usuario no existe');
        }

        return $this->usuarioRepository->buscarPorId($userId);
    }

    public function eliminarUsuario(
        int $userId,
        int $usuarioAuthenticadoId,
    ): void {
        if (!$this->usuarioRepository->esAdmin($usuarioAuthenticadoId)) {
            throw new DomainException('No tienes permisos para eliminar usuarios');
        }

        $eliminado = $this->usuarioRepository->eliminarUsuario($userId);

        if (!$eliminado) {
            throw new OutOfBoundsException('El usuario no existe');
        }
    }

    public function listarUsuarios(
        mixed $search,
        mixed $order,
        mixed $limit,
        mixed $offset,
        ?int $usuarioAutenticadoId
    ): array
    {
        if ($search !== null && !is_string($search)) {
            throw new InvalidArgumentException(
                'Parametro search invalido'
            );
        }

        if ($order !== null && !is_string($order)) {
            throw new InvalidArgumentException(
                'Parametro order invalido'
            );
        }

        $order = strtolower($order ?? 'asc');

        if (!in_array($order, ['asc', 'desc'], true)) {
            throw new InvalidArgumentException(
                'El parametro order debe que ser asc o desc'
            );
        }

        $limit = $limit === null
            ? 20
            : filter_var($limit, FILTER_VALIDATE_INT);
        
        $offset = $offset === null
            ? 0
            : filter_var($offset, FILTER_VALIDATE_INT);
        
        if ($limit === false || $limit < 1 || $limit > 50) {
            throw new InvalidArgumentException(
                'Limit debe ser entre 1 y 50'
            );
        }

        if ($offset === false || $offset < 0) {
            throw new InvalidArgumentException(
                'Offset debe ser mayor o igual a 0'
            );
        }

        $search = $search === null
            ? null
            : trim($search);
        
        $soloPublicos = $usuarioAutenticadoId === null;

        $esAdmin = $usuarioAutenticadoId !== null
            && $this->usuarioRepository->esAdmin($usuarioAutenticadoId);

        $usuarios = $this->usuarioRepository->listar(
            $search,
            $order,
            $limit,
            $offset,
            $usuarioAutenticadoId,
            $soloPublicos,
            $esAdmin
        );

        $total = $this-> usuarioRepository->contarListado($search,$usuarioAutenticadoId,$soloPublicos);

        return [
            'usuarios' => $usuarios,
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
        ];
    }
}