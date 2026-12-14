<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Isolated FCM HTTP v1 transport. Not an audience or authorization engine. */
final class LbmFcmTransport
{
    private const PROJECT = 'liquidity-by-murshid';
    private const EMAIL = 'lbm-fcm-sender@liquidity-by-murshid.iam.gserviceaccount.com';
    private const OAUTH = 'https://oauth2.googleapis.com/token';
    private ?string $accessToken = null;
    private int $expiresAt = 0;

    public function __construct(private readonly string $credentialPath) {}

    private static function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    private function token(): string
    {
        if ($this->accessToken !== null && time() < $this->expiresAt - 60) {
            return $this->accessToken;
        }
        if (!is_file($this->credentialPath) || !is_readable($this->credentialPath)) {
            throw new RuntimeException('LBM_FCM_CREDENTIAL_UNAVAILABLE');
        }
        try {
            $c = json_decode(file_get_contents($this->credentialPath), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            throw new RuntimeException('LBM_FCM_CREDENTIAL_INVALID');
        }
        if (($c['type'] ?? null) !== 'service_account' || ($c['project_id'] ?? null) !== self::PROJECT ||
            ($c['client_email'] ?? null) !== self::EMAIL || ($c['token_uri'] ?? null) !== self::OAUTH ||
            !is_string($c['private_key'] ?? null) || ($c['private_key_id'] ?? null) === '818f47c6078c992ebc3e0eaf71c0b7d65f293c97') {
            throw new RuntimeException('LBM_FCM_CREDENTIAL_IDENTITY_MISMATCH');
        }
        $now = time();
        $head = self::b64(json_encode(['alg'=>'RS256','typ'=>'JWT'], JSON_THROW_ON_ERROR));
        $claims = self::b64(json_encode(['iss'=>self::EMAIL,'scope'=>'https://www.googleapis.com/auth/firebase.messaging',
            'aud'=>self::OAUTH,'iat'=>$now,'exp'=>$now+3600], JSON_THROW_ON_ERROR));
        $unsigned = "$head.$claims";
        if (!openssl_sign($unsigned, $signature, $c['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('LBM_FCM_SIGNING_FAILED');
        }
        try {
            $response = Http::asForm()->acceptJson()->connectTimeout(5)->timeout(15)->post(self::OAUTH, [
                'grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'=>$unsigned.'.'.self::b64($signature),
            ]);
        } catch (\Throwable) {
            throw new RuntimeException('LBM_FCM_OAUTH_TRANSPORT_FAILED');
        }
        $token = $response->json('access_token');
        $ttl = $response->json('expires_in');
        if (!$response->successful() || !is_string($token) || $token === '' || !is_numeric($ttl) || (int)$ttl <= 60) {
            throw new RuntimeException('LBM_FCM_OAUTH_REJECTED');
        }
        $this->accessToken = $token;
        $this->expiresAt = $now + min((int)$ttl, 3600);
        return $token;
    }

    /** Only a previously authorized individual device. No topics, no confidential signal payload. */
    public function send(string $deviceToken, string $notificationId, bool $validateOnly = true): array
    {
        if (strlen($deviceToken) < 20 || strlen($deviceToken) > 4096 || preg_match('/\s/', $deviceToken) ||
            !preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $notificationId)) {
            throw new RuntimeException('LBM_FCM_INVALID_TARGET');
        }
        $token = $this->token();
        try {
            $response = Http::withToken($token)->acceptJson()->connectTimeout(5)->timeout(15)
                ->post('https://fcm.googleapis.com/v1/projects/'.self::PROJECT.'/messages:send', [
                    'validate_only'=>$validateOnly,
                    'message'=>[
                        'token'=>$deviceToken,
                        'notification'=>['title'=>'Liquidity by Murshid','body'=>'You have a new notification. Open the app to view it.'],
                        'data'=>['notification_id'=>$notificationId],
                        'android'=>['priority'=>'high','ttl'=>'300s','notification'=>['channel_id'=>'lbm-alerts','sound'=>'default','visibility'=>'PRIVATE']],
                    ],
                ]);
        } catch (\Throwable) {
            // Ambiguous transport failures require an outbox policy; no blind resend here.
            return ['status'=>'unknown','http'=>0,'provider_code'=>null];
        }
        if ($response->successful() && is_string($response->json('name'))) {
            return ['status'=>$validateOnly?'validated':'accepted','http'=>$response->status(),'provider_code'=>null];
        }
        $code = null;
        foreach ((array)$response->json('error.details', []) as $detail) {
            if (is_array($detail) && ($detail['@type'] ?? '') === 'type.googleapis.com/google.firebase.fcm.v1.FcmError') {
                $code = $detail['errorCode'] ?? null;
                break;
            }
        }
        $code = is_string($code) && preg_match('/^[A-Z_]{1,64}$/D', $code) ? $code : null;
        $http = $response->status();
        if ($http === 401) { $this->accessToken = null; }
        return ['status'=>$code === 'UNREGISTERED' ? 'unregistered' : (in_array($http,[429,500,502,503,504],true)?'retryable':'rejected'),
            'http'=>$http,'provider_code'=>$code];
    }
}
