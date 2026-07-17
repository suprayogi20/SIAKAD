<?php

namespace App\Services;

class BarisImporException extends \RuntimeException
{
    public function __construct(public readonly array $pesan)
    {
        parent::__construct(implode(' ', $pesan));
    }
}
