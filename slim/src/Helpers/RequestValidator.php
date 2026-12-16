<?php

use Psr\Http\Message\ServerRequestInterface;

class RequestValidator
{
    public function obtenerUsuarioAutentciado(
        ServerRequestInterface $request
    ) : ?int
    {
        $userId = $request->getAttribute('userId');

        if (!is_int($userId) || $userId <= 0) {
            return null;
        }

        return $userId;
    }

    public function validarId(mixed $valor): ?int
    {
        $id = filter_var(
            $valor,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id === null || $id <= 0) {
            return null;
        }

        return $id;
    }
}