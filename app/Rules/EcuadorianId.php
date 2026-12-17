<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Cédula de identidad ecuatoriana: 10 dígitos, provincia válida y dígito verificador (módulo 10). */
class EcuadorianId implements ValidationRule
{
    public static function isValid(string $id): bool
    {
        if (! preg_match('/^\d{10}$/', $id)) {
            return false;
        }
        $province = (int) substr($id, 0, 2);
        if (($province < 1 || $province > 24) && $province !== 30) {
            return false;
        }
        if ((int) $id[2] > 5) {
            return false;
        }
        $sum = 0;
        foreach ([2, 1, 2, 1, 2, 1, 2, 1, 2] as $i => $coef) {
            $p = (int) $id[$i] * $coef;
            $sum += $p > 9 ? $p - 9 : $p;
        }

        return (10 - $sum % 10) % 10 === (int) $id[9];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isValid((string) $value)) {
            $fail('La cédula no es válida (revisa los 10 dígitos).');
        }
    }
}
