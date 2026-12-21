<?php

declare(strict_types=1);

namespace naffiq\telegram\channel;

final readonly class Response
{
    public function __construct(
        public bool $ok,
        public mixed $result = null,
        public ?int $error_code = null,
        public ?string $description = null,
        public ?object $parameters = null,
    ) {
    }

    public function isOk(): bool
    {
        return $this->ok;
    }

    public function getResult(): mixed
    {
        return $this->result;
    }
}
