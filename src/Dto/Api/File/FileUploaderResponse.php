<?php

declare(strict_types=1);

namespace App\Dto\Api\File;

use App\Dto\Api\Network\IpInsightResponse;

final readonly class FileUploaderResponse
{
    public function __construct(
        public ?string $ip,
        public ?string $browser,
        public ?IpInsightResponse $insight,
    ) {
    }
}
