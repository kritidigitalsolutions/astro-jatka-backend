<?php
namespace App\Services;

use App\Models\AdminModel\SystemFlag;
use Illuminate\Support\Facades\Http;

class OneSignalService
{
    protected $appId;
    protected $apiKey;
    protected $androidId;

    public function __construct()
    {
        $systemflag = SystemFlag::whereIn('name', ['OneSignalAppId', 'OneSignalRestApiKey', 'OneSignalAndroidChannelId'])->get()->pluck('value', 'name');
        $this->appId = $systemflag['OneSignalAppId'] ?? env('ONESIGNAL_APP_ID');
        $this->apiKey = $systemflag['OneSignalRestApiKey'] ?? env('ONESIGNAL_REST_API_KEY');
        $this->androidId = $systemflag['OneSignalAndroidChannelId'] ?? null;
    }

    public function sendNotification(array $userIds, array $notification)
    {
        $userIds = array_values(array_filter($userIds));
        if (empty($userIds) || empty($this->appId) || empty($this->apiKey)) {
            return ['skipped' => true, 'reason' => 'Missing OneSignal credentials or recipients'];
        }

        $isV2Key = str_starts_with((string) $this->apiKey, 'os_v2_');
        $url = $isV2Key ? 'https://api.onesignal.com/notifications?c=push' : 'https://onesignal.com/api/v1/notifications';

        $headers = [
            'Authorization' => ($isV2Key ? 'Key ' : 'Basic ') . $this->apiKey,
            'Content-Type' => 'application/json',
        ];

        $isCustom = isset($notification['priority']) && $notification['priority'] === 'custom';
        $isSilent = $notification['content_available'] ?? false;

        $payload = [
            'app_id' => $this->appId,
            $isV2Key ? 'include_subscription_ids' : 'include_player_ids' => $userIds,
            'data' => [
                'title' => $notification['title'] ?? '',
                'description' => $notification['body']['description'] ?? '',
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                'body' => json_encode($notification['body'] ?? []),
            ],
            'android' => [
                'priority' => $isCustom ? 10 : 5,
                'sound' => $isCustom && !$isSilent ? 'app_sound' : null,
            ],
            'ios_attachments' => $notification['attachments'] ?? null,
            'ios_badgeType' => 'Increase',
            'ios_badgeCount' => 1,
            'ios_sound' => $isCustom && !$isSilent ? 'app_sound.wav' : null,
        ];

        if ($isSilent) {
            unset($payload['headings'], $payload['contents']);
            $payload['content_available'] = true;
        } else {
            $payload['headings'] = [
                'en' => $notification['title'] ?? 'Astro Jatakamitra',
            ];
            $payload['contents'] = [
                'en' => $notification['body']['description'] ?? ($notification['title'] ?? ''),
            ];
        }

        if ($isCustom && !$isSilent && !empty($this->androidId) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', (string) $this->androidId)) {
            $payload['android_channel_id'] = $this->androidId;
        }

        $response = Http::withHeaders($headers)->post($url, $payload);
        if (!$response->successful()) {
            \Illuminate\Support\Facades\Log::warning('OneSignal notification failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }

        return $response->json();
    }









}
