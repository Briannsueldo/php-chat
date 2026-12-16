<?php

class Usuario
{
    private ?int $id;
    private string $username;
    private string $nombre;
    private string $password;
    private bool $esPublico;
    private bool $isAdmin;
    private ?string $token;
    private ?string $tokenExpiredAt;
    private ?string $createdAt;

    public function __construct(
        ?int $id,
        string $username,
        string $nombre,
        string $password,
        bool $esPublico,
        bool $isAdmin = false,
        ?string $token = null,
        ?string $tokenExpiredAt = null,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->username = $username;
        $this->nombre = $nombre;
        $this->password = $password;
        $this->esPublico = $esPublico;
        $this->isAdmin = $isAdmin;
        $this->token = $token;
        $this->tokenExpiredAt = $tokenExpiredAt;
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }
}