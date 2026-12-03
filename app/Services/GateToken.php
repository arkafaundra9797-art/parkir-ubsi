<?php
namespace App\Services;

use App\Models\Gate;

class GateToken
{
    public function make(Gate $gate): string
    {
        $payload = $this->encode(json_encode(['g' => $gate->id, 'v' => $gate->key_version]));

        return $payload . '.' . $this->sign($payload, $gate->qr_secret);
    }

    public function resolve(string $token): ?Gate
    {
        [$payload, $signature] = array_pad(explode('.', $token, 2), 2, '');

        $data = json_decode($this->decode($payload), true);
        if (! is_array($data) || ! isset($data['g'], $data['v'])) {
            return null;
        }

        $gate = Gate::find((int) $data['g']);
        if (! $gate || ! $gate->is_active || (int) $gate->key_version !== (int) $data['v']) {
            return null;
        }

        return hash_equals($this->sign($payload, $gate->qr_secret), $signature) ? $gate : null;
    }

    private function sign(string $payload, string $secret): string
    {
        return $this->encode(hash_hmac('sha256', $payload, $secret, true));
    }

    private function encode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private function decode(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'), true);
    }
}