<?php

namespace App\Services;

use App\Exceptions\FacturationException;
use Throwable;

final class FacturationTransaction
{
    public function dansUneTransaction(
        callable $operation,
        string $messageDemarrage,
        string $messageValidation,
    ): mixed {
        $db = db_connect();
        if (! $db->transBegin()) {
            throw new FacturationException($messageDemarrage);
        }

        try {
            $resultat = $operation();
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new FacturationException($messageValidation);
            }

            return $resultat;
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
