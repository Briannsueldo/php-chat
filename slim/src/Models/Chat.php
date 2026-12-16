<?php

class Chat {
    private ?int $id;
    private int $creadoPor;
    private int $usuarioId;
    private ?string $nombre;
    private ?string $descripcion;
    private ?string $color;
    private bool $estaBloqueado;
    private ?string $createdAt;

    public function __construct(
        ?int $id,
        int $creadoPor,
        int $usuarioId,
        ?string $nombre = null,
        ?string $descripcion = "",
        ?string $color = null,
        bool $estaBloqueado = false,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->creadoPor = $creadoPor;
        $this->usuarioId = $usuarioId;
        $this->nombre = $nombre;
        $this->descripcion = $descripcion;
        $this->color = $color;
        $this->estaBloqueado = $estaBloqueado;
        $this->createdAt = $createdAt;
    }

        public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreadoPor(): int
    {
        return $this->creadoPor;
    }

    public function getUsuarioId(): int
    {
        return $this->usuarioId;
    }

    public function getNombre(): ?string
    {
        return $this->nombre;
    }

    public function getDescripcion(): string
    {
        return $this->descripcion;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function estaBloqueado(): bool
    {
        return $this->estaBloqueado;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }
}