<?php

if (! function_exists('eur')) {
    function eur(int|float|string|null $amount): string
    {
        return number_format((float) $amount, 2, ',', ' ').' €';
    }
}
