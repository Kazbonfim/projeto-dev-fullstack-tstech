<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Infrastructure\Models\IdempotencyKey;
use Illuminate\Support\Carbon;

final class IdempotencyKeyRepository
{
    public function findByScopeAndKey(string $scope, string $key): ?IdempotencyKey
    {
        return IdempotencyKey::query()
            ->where('scope', $scope)
            ->where('idempotency_key', $key)
            ->first();
    }

    public function store(
        string $scope,
        string $key,
        string $requestHash,
        int $responseStatus,
        string $responseBody
    ): IdempotencyKey {
        return IdempotencyKey::query()->create([
            'scope' => $scope,
            'idempotency_key' => $key,
            'request_hash' => $requestHash,
            'response_status' => $responseStatus,
            'response_body' => $responseBody,
            'created_at' => Carbon::now(),
        ]);
    }
}
