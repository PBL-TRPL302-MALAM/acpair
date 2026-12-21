<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OtpMailService
{
    /**
     * Mengirim email OTP melalui HTTPS API (Brevo / Resend) agar tidak bergantung pada port SMTP.
     *
     * @return array{ok: bool, status: int, code?: string, message?: string, debug?: array<string, mixed>}
     */
    public static function sendOtp(
        string $email,
        string $otpCode,
        int $ttlMinutes = 5,
        string $role = 'pelanggan',
        string $purpose = 'register',
    ): array {
        $provider = strtolower(trim((string) config('services.otp_mail.provider', 'brevo')));
        $apiKey = trim((string) config('services.otp_mail.api_key', ''));
        $fromAddress = trim((string) (config('services.otp_mail.from_address') ?: config('mail.from.address', '')));
        $fromName = trim((string) (config('services.otp_mail.from_name') ?: config('mail.from.name', 'AcPair')));

        if ($apiKey === '' || $fromAddress === '') {
            $missing = $apiKey === '' ? 'OTP_MAIL_API_KEY' : 'MAIL_FROM_ADDRESS';
            Log::error('Konfigurasi pengiriman email OTP belum lengkap.', [
                'provider' => $provider,
                'missing' => $missing,
                'email' => $email,
                'role' => $role,
                'purpose' => $purpose,
            ]);

            return self::failureResult(
                status: 503,
                code: 'OTP_MAIL_NOT_CONFIGURED',
                message: 'Layanan pengiriman email OTP belum dikonfigurasi.',
                debug: app()->environment('local') ? [
                    'provider' => $provider,
                    'missing' => $missing,
                    'otp_code' => $otpCode,
                ] : []
            );
        }

        $subject = $purpose === 'reset_pin'
            ? 'Kode Verifikasi Reset PIN AcPair'
            : 'Kode Verifikasi OTP AcPair';

        $html = view('emails.registration-otp', [
            'otpCode' => $otpCode,
            'ttlMinutes' => $ttlMinutes,
            'role' => $role,
            'purpose' => $purpose,
        ])->render();

        try {
            $response = match ($provider) {
                'brevo' => Http::timeout(8)
                    ->connectTimeout(5)
                    ->acceptJson()
                    ->withHeaders([
                        'api-key' => $apiKey,
                    ])
                    ->post('https://api.brevo.com/v3/smtp/email', [
                        'sender' => [
                            'name' => $fromName !== '' ? $fromName : 'AcPair',
                            'email' => $fromAddress,
                        ],
                        'to' => [
                            ['email' => $email],
                        ],
                        'subject' => $subject,
                        'htmlContent' => $html,
                    ]),
                'resend' => Http::timeout(8)
                    ->connectTimeout(5)
                    ->acceptJson()
                    ->withToken($apiKey)
                    ->post('https://api.resend.com/emails', [
                        'from' => ($fromName !== '' ? $fromName : 'AcPair') . " <{$fromAddress}>",
                        'to' => [$email],
                        'subject' => $subject,
                        'html' => $html,
                    ]),
                default => null,
            };

            if ($response === null) {
                Log::error('Provider pengiriman email OTP tidak didukung.', [
                    'provider' => $provider,
                    'email' => $email,
                    'role' => $role,
                    'purpose' => $purpose,
                ]);

                return self::failureResult(
                    status: 503,
                    code: 'OTP_MAIL_PROVIDER_INVALID',
                    message: 'Provider email OTP tidak valid.',
                    debug: app()->environment('local') ? [
                        'provider' => $provider,
                        'otp_code' => $otpCode,
                    ] : []
                );
            }

            if ($response->failed()) {
                Log::error('Pengiriman email OTP via HTTPS API gagal.', [
                    'provider' => $provider,
                    'email' => $email,
                    'role' => $role,
                    'purpose' => $purpose,
                    'http_status' => $response->status(),
                    'response_body' => $response->body(),
                ]);

                return self::failureResult(
                    status: 502,
                    code: 'OTP_MAIL_DELIVERY_FAILED',
                    message: 'Gagal mengirim kode OTP ke email. Silakan coba beberapa saat lagi.',
                    debug: app()->environment('local') ? [
                        'provider' => $provider,
                        'http_status' => $response->status(),
                        'response_body' => $response->body(),
                        'otp_code' => $otpCode,
                    ] : []
                );
            }

            return [
                'ok' => true,
                'status' => 200,
            ];
        } catch (\Throwable $e) {
            Log::error('Exception saat mengirim email OTP via HTTPS API.', [
                'provider' => $provider,
                'email' => $email,
                'role' => $role,
                'purpose' => $purpose,
                'error' => $e->getMessage(),
            ]);

            return self::failureResult(
                status: 502,
                code: 'OTP_MAIL_DELIVERY_FAILED',
                message: 'Layanan email OTP sedang mengalami gangguan. Silakan coba beberapa saat lagi.',
                debug: app()->environment('local') ? [
                    'provider' => $provider,
                    'error' => $e->getMessage(),
                    'otp_code' => $otpCode,
                ] : []
            );
        }
    }

    /**
     * @param  array<string, mixed>  $debug
     * @return array{ok: bool, status: int, code: string, message: string, debug?: array<string, mixed>}
     */
    private static function failureResult(int $status, string $code, string $message, array $debug = []): array
    {
        $result = [
            'ok' => false,
            'status' => $status,
            'code' => $code,
            'message' => $message,
        ];

        if ($debug !== []) {
            $result['debug'] = $debug;
        }

        return $result;
    }
}
