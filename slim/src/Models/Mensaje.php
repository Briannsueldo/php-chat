<?php

class Mensaje
{
    private ?int $id;
    private int $chatId;
    private int $enviadoPor;
    private string $texto;
    private ?string $createdAt;

    public function __construct(
        ?int $id,
        int $chatId,
        int $enviadoPor,
        string $texto,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->chatId = $chatId;
        $this->enviadoPor = $enviadoPor;
        $this->texto = $texto;
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getChatId(): int
    {
        return $this->chatId;
    }

    public function getEnviadoPor(): int
    {
        return $this->enviadoPor;
    }

    public function getTexto(): string
    {
        return $this->texto;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }
}