<?php

namespace Etdv\Wcms\Settings;

final readonly class ContactDetails
{
    public function __construct(
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $address = null,
        public ?string $openingHours = null,
    ) {}

    public function isEmpty(): bool
    {
        return $this->email === null && $this->phone === null && $this->address === null && $this->openingHours === null;
    }
}
