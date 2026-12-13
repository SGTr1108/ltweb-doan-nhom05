<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

final readonly class RefundOperation
{
    private const PURPOSE = 'admin-refund:v1';

    private function __construct(public string $key, public int $expiresAt) {}

    public static function issue(int $receiptId, int $adminId): array
    {
        $expires = now()->addMinutes(15)->startOfSecond();
        $claims = [
            'purpose' => self::PURPOSE,
            'id' => (string) Str::uuid(),
            'receipt' => $receiptId,
            'admin' => $adminId,
            'exp' => $expires->timestamp,
        ];

        return [
            'refund_operation_id' => Crypt::encryptString(json_encode($claims, JSON_THROW_ON_ERROR)),
            'expires_at' => $expires->toIso8601String(),
        ];
    }

    public static function verify(string $token, int $receiptId, int $adminId): self
    {
        $invalid = fn () => ValidationException::withMessages([
            'refund_operation_id' => ['Mã thao tác hoàn tiền không hợp lệ.'],
        ]);
        $encoded = base64_decode($token, true);
        if ($encoded === false || base64_encode($encoded) !== $token) {
            throw $invalid();
        }
        try {
            $claims = json_decode(Crypt::decryptString($token), true, 8, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            throw $invalid();
        }

        if (($claims['purpose'] ?? null) !== self::PURPOSE
            || ($claims['receipt'] ?? null) !== $receiptId || ($claims['admin'] ?? null) !== $adminId
            || ! is_int($claims['exp'] ?? null) || ! Str::isUuid($claims['id'] ?? null)) {
            throw $invalid();
        }

        // Expiry applies only to first use. Resolve existing E19 under lock first.
        return new self(self::PURPOSE.':'.$claims['id'], $claims['exp']);
    }
}
