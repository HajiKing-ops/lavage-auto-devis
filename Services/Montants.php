<?php

declare(strict_types=1);

final class Montants
{
    public const MAX_QUANTITE = 2147483647; // INT signé de Asso_4.

    public static function centimes(string $decimal): int
    {
        if (!preg_match('/^([0-9]{1,6})\.([0-9]{2})$/D', $decimal, $parts)) {
            throw new UnexpectedValueException('Prix catalogue invalide.');
        }
        return (int) $parts[1] * 100 + (int) $parts[2];
    }

    public static function calculer(int $unitaire, int $quantite, int $tauxBp): array
    {
        if ($unitaire < 0 || $unitaire > 99999999 || $quantite < 1 || $quantite > self::MAX_QUANTITE
            || $tauxBp < 0 || $tauxBp > 10000 || PHP_INT_SIZE < 8) {
            throw new UnexpectedValueException('Montants hors limites.');
        }
        $ht = $unitaire * $quantite;
        // Décomposer évite de dépasser un entier 64 bits avant la division.
        $tvaBlocsEntiers = intdiv($ht, 10000) * $tauxBp;
        // Ajouter un demi-diviseur arrondit la fraction au centime le plus proche.
        $tvaReste = intdiv(($ht % 10000) * $tauxBp + 5000, 10000);
        $tva = $tvaBlocsEntiers + $tvaReste;
        return ['ht' => $ht, 'tva' => $tva, 'ttc' => $ht + $tva];
    }

    public static function decimal(int $centimes): string
    {
        return intdiv($centimes, 100) . ',' . str_pad((string) ($centimes % 100), 2, '0', STR_PAD_LEFT);
    }
}
