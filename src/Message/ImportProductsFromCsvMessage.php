<?php

namespace App\Message;

class ImportProductsFromCsvMessage
{
    public function __construct(public readonly string $filePath) {}
}