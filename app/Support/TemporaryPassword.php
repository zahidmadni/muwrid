<?php

namespace App\Support;

/** A password staff hand to a customer, who must replace it at the next sign-in. */
final class TemporaryPassword
{
    /** Easy to read out: no symbols or look-alike characters, and always valid for the password rules. */
    public static function generate(): string
    {
        $pick = fn (string $from, int $length) => implode('', array_map(fn () => $from[random_int(0, strlen($from) - 1)], range(1, $length)));

        return $pick('ABCDEFGHJKMNPQRSTUVWXYZ', 4).$pick('abcdefghjkmnpqrstuvwxyz', 4).$pick('23456789', 4);
    }
}
