<?php

class MensajeRepository
{
    public function __construct(private PDO $pdo){}

    public function buscarPorId(int $messageId): ?array {
        $sql = '
            SELECT id, enviado_por
            FROM mensaje
            WHERE id = :id
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $messageId, PDO::PARAM_INT);
        $stmt->execute();

        $mensaje = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($mensaje === false) {
            return null;
        }

        $mensaje['id'] = (int) $mensaje['id'];
        $mensaje['enviado_por'] = (int) $mensaje['enviado_por'];

        return $mensaje;
    }

    public function eliminar(int $messageId): void {
        $sql = '
            DELETE
            FROM mensaje
            WHERE id = :id
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->bindValue(':id', $messageId, PDO::PARAM_INT);
        $stmt->execute();
    }
}