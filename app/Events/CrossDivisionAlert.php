<?php

namespace App\Events;

use App\Enums\RoleCode;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CrossDivisionAlert
{
    use Dispatchable, SerializesModels;

    /**
     * @param  array<int, RoleCode>  $targetRoles
     */
    public function __construct(
        public array $targetRoles,
        public string $title,
        public string $message,
        public ?string $url = null,
        public ?string $documentNumber = null,
    ) {}
}
