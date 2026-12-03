<?php
namespace App\Exceptions;

class EntryException extends \RuntimeException
{
    public function __construct(
        public string $errorCode,
        string $message,
        public int $status = 422,
        public array $context = [],
    ) {
        parent::__construct($message);
    }
}