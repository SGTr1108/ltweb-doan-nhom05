<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\GiaoDichThanhToan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class MoMoGateway
{
    private const CREATE = 'https://test-payment.momo.vn/v2/gateway/api/create';

    public function configured(bool $callbacks = true): bool
    {
        foreach (['partner_code', 'access_key', 'secret_key'] as $key) {
            if (! is_string(config("momo.$key")) || blank(config("momo.$key"))) {
                return false;
            }
        }

        if ($callbacks) {
            foreach (['redirect_url' => 'return', 'ipn_url' => 'ipn'] as $key => $path) {
                $url = config("momo.$key");
                if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL)
                    || ! str_starts_with($url, 'https://') || parse_url($url, PHP_URL_USER) !== null
                    || ! str_ends_with(parse_url($url, PHP_URL_PATH) ?? '', '/thanh-toan/momo/'.$path)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function sign(array $fields): string
    {
        $fields['accessKey'] = config('momo.access_key');
        ksort($fields, SORT_STRING);
        $pairs = [];
        foreach ($fields as $key => $value) {
            $pairs[] = $key.'='.$value;
        }

        return hash_hmac('sha256', implode('&', $pairs), config('momo.secret_key'));
    }

    public function safeUrl(mixed $url): bool
    {
        return is_string($url) && strlen($url) <= 4096 && filter_var($url, FILTER_VALIDATE_URL)
            && str_starts_with($url, 'https://test-payment.momo.vn/v2/gateway/pay?')
            && ! str_contains($url, '\\') && filled(parse_url($url, PHP_URL_QUERY));
    }

    public static function orderInfo(string $id): string
    {
        return 'Thanh toan '.$id;
    }

    // Null means no trustworthy create result. Never retry the POST automatically.
    public function create(GiaoDichThanhToan $attempt): ?array
    {
        $payload = [
            'partnerCode' => config('momo.partner_code'),
            'requestId' => $attempt->ma_yeu_cau,
            'orderId' => $attempt->ma_don_cong_thanh_toan,
            'orderInfo' => self::orderInfo($attempt->ma_don_cong_thanh_toan),
            'amount' => $attempt->so_tien_yeu_cau,
            'requestType' => 'captureWallet',
            'ipnUrl' => config('momo.ipn_url'),
            'redirectUrl' => config('momo.redirect_url'),
            'extraData' => '',
        ];
        try {
            $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(30)
                ->post(self::CREATE, $payload + [
                    'signature' => $this->sign($payload), 'lang' => 'vi', 'autoCapture' => true,
                ]);
        } catch (ConnectionException) {
            return null;
        }

        $data = $response->json();
        if (! $response->ok() || ! is_array($data) || ! is_int($data['resultCode'] ?? null)
            || ! is_int($data['responseTime'] ?? null) || ! is_string($data['message'] ?? null)) {
            return null;
        }
        foreach (['partnerCode', 'requestId', 'orderId', 'amount'] as $key) {
            if (($data[$key] ?? null) !== $payload[$key]) {
                return null;
            }
        }

        $url = $data['payUrl'] ?? '';
        if (! is_string($url) || ($data['resultCode'] === 0 && ! $this->safeUrl($url))) {
            return null;
        }

        // The wallet v2 example omits this field. Verify it whenever supplied.
        if (array_key_exists('signature', $data)) {
            $signed = array_intersect_key($data, array_flip([
                'amount', 'message', 'orderId', 'partnerCode', 'requestId', 'responseTime', 'resultCode',
            ]));
            if (! is_string($data['signature']) || ! hash_equals($this->sign($signed + ['payUrl' => $url]), $data['signature'])) {
                return null;
            }
        }

        return ['code' => $data['resultCode'], 'url' => $data['resultCode'] === 0 ? $url : null];
    }

    public function verifyNotification(array $body): bool
    {
        if (! $this->configured(false) || ($body['partnerCode'] ?? null) !== config('momo.partner_code')
            || ! is_string($body['signature'] ?? null)) {
            return false;
        }

        $signed = [];
        foreach (['orderId', 'requestId', 'orderInfo', 'orderType', 'partnerCode', 'payType', 'message', 'extraData'] as $key) {
            if (! is_string($body[$key] ?? null)) {
                return false;
            }
            $signed[$key] = $body[$key];
        }
        foreach (['amount', 'responseTime', 'resultCode', 'transId'] as $key) {
            if (! is_int($body[$key] ?? null)) {
                return false;
            }
            $signed[$key] = $body[$key];
        }

        return $body['amount'] > 0 && $body['responseTime'] > 0 && $body['resultCode'] >= 0
            && $body['transId'] >= 0 && filled($body['payType'])
            && strlen($body['orderId']) <= 64 && strlen($body['requestId']) <= 64
            && ($body['resultCode'] !== 0 || $body['transId'] > 0)
            && $body['orderType'] === 'momo_wallet' && $body['extraData'] === ''
            && $body['orderInfo'] === self::orderInfo($body['orderId'])
            && hash_equals($this->sign($signed), $body['signature']);
    }
}
