<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class GcashSettingsService
{
    public const DEFAULT_INSTRUCTIONS = "1. Open your GCash app and tap Send Money (or Pay QR).\n2. Scan the Admin GCash QR code or send the exact amount to the GCash Mobile Number shown below.\n3. Double-check the Account Name and Amount before confirming your transfer.\n4. Copy the 13-digit GCash Reference Number and take a screenshot of your GCash receipt.\n5. Upload your GCash screenshot and Reference Number below so Admin can verify and mark your invoice Paid.";

    /**
     * Load all GCash payment configuration settings.
     *
     * @return array{
     *     enabled:bool,
     *     account_name:string,
     *     account_number:string,
     *     qr_code_path:string,
     *     qr_code_url:?string,
     *     instructions:string,
     *     paymongo_secret_key:string,
     *     paymongo_configured:bool,
     *     manual_configured:bool
     * }
     */
    public function getSettings(): array
    {
        $rows = Setting::where('group', 'gcash')->pluck('value', 'key');

        $enabled = ($rows['gcash_enabled'] ?? '1') === '1';
        $accountName = trim((string) ($rows['gcash_account_name'] ?? ''));
        if ($accountName === '') {
            $accountName = config('app.name') . ' Billing';
        }
        $accountNumber = trim((string) ($rows['gcash_account_number'] ?? ''));
        $qrCodePath = trim((string) ($rows['gcash_qr_code'] ?? ''));
        $instructions = trim((string) ($rows['gcash_instructions'] ?? ''));
        if ($instructions === '') {
            $instructions = self::DEFAULT_INSTRUCTIONS;
        }
        $paymongoKey = trim((string) ($rows['paymongo_secret_key'] ?? ''));

        return [
            'enabled' => $enabled,
            'account_name' => $accountName,
            'account_number' => $accountNumber,
            'qr_code_path' => $qrCodePath,
            'qr_code_url' => $qrCodePath !== '' ? asset('storage/' . ltrim($qrCodePath, '/')) : null,
            'instructions' => $instructions,
            'paymongo_secret_key' => $paymongoKey,
            'paymongo_configured' => $paymongoKey !== '',
            'manual_configured' => $accountNumber !== '' || $qrCodePath !== '',
        ];
    }

    /**
     * Public-safe GCash settings for Client Portal views & emails (never exposes secret keys).
     */
    public function getPublicSettings(): array
    {
        $settings = $this->getSettings();
        unset($settings['paymongo_secret_key']);

        return $settings;
    }

    /**
     * Persist customized Admin GCash account settings and optional QR code image.
     */
    public function updateSettings(array $data, ?UploadedFile $qrFile = null, bool $removeQr = false): void
    {
        $currentQr = trim((string) Setting::where('key', 'gcash_qr_code')->value('value'));
        $newQrPath = $currentQr;

        if ($removeQr && $currentQr !== '') {
            Storage::disk('public')->delete($currentQr);
            $newQrPath = '';
        }

        if ($qrFile) {
            if ($currentQr !== '') {
                Storage::disk('public')->delete($currentQr);
            }
            $newQrPath = $qrFile->store('gcash-qr', 'public');
        }

        $values = [
            'gcash_enabled' => !empty($data['gcash_enabled']) ? '1' : '0',
            'gcash_account_name' => trim((string) ($data['gcash_account_name'] ?? '')),
            'gcash_account_number' => trim((string) ($data['gcash_account_number'] ?? '')),
            'gcash_qr_code' => $newQrPath,
            'gcash_instructions' => trim((string) ($data['gcash_instructions'] ?? self::DEFAULT_INSTRUCTIONS)),
        ];

        if (array_key_exists('paymongo_secret_key', $data)) {
            $values['paymongo_secret_key'] = trim((string) ($data['paymongo_secret_key'] ?? ''));
        }

        foreach ($values as $key => $value) {
            $type = $key === 'gcash_instructions' ? 'textarea' : 'text';
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'group' => 'gcash',
                    'type' => $type,
                ]
            );
            Cache::forget("setting_{$key}");
        }
    }
}
