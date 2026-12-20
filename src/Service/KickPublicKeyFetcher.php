<?php

declare(strict_types=1);

namespace App\Service;

interface KickPublicKeyFetcher
{
    public function fetchPublicKey(): string;
}
