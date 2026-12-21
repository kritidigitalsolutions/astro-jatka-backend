<?php

namespace App\Models\UserModel;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserDeviceDetail extends Model
{
    use HasFactory;
    protected $table = 'user_device_details';
    protected $fillable = [
        'userId',
        'appId',
        'deviceId',
        'fcmToken',
        'deviceLocation',
        'deviceManufacturer',
        'deviceModel',
        'appVersion',
        'subscription_id',
        'subscription_id_web'
    ];

    /**
     * Safely create or update device push tokens for a user/astrologer from login or device requests
     * without crashing on missing nested keys or overwriting valid tokens with empty values.
     */
    public static function syncFromRequest(int $userId, $req): ?self
    {
        if ($userId <= 0) {
            return null;
        }

        $nested = is_array($req->userDeviceDetails ?? null) ? $req->userDeviceDetails : [];
        $hasPayload = !empty($nested)
            || !empty($req->fcmToken)
            || !empty($req->subscription_id)
            || !empty($req->subscription_id_web)
            || !empty($req->deviceId);

        if (!$hasPayload) {
            return null;
        }

        $pick = static function (string $key, $default = null) use ($nested, $req) {
            $val = $nested[$key] ?? ($req->input($key) ?? $default);
            return is_string($val) ? trim($val) : $val;
        };

        $fcmToken = $pick('fcmToken');
        $subId = $pick('subscription_id');
        $subIdWeb = $pick('subscription_id_web');
        $deviceId = $pick('deviceId');

        $record = static::where('userId', $userId)->first();
        if ($record) {
            if (!empty($pick('appId'))) {
                $record->appId = $pick('appId');
            }
            if (!empty($deviceId)) {
                $record->deviceId = $deviceId;
            }
            if (!empty($fcmToken)) {
                $record->fcmToken = $fcmToken;
            }
            if (!empty($pick('deviceLocation'))) {
                $record->deviceLocation = $pick('deviceLocation');
            }
            if (!empty($pick('deviceManufacturer'))) {
                $record->deviceManufacturer = $pick('deviceManufacturer');
            }
            if (!empty($pick('deviceModel'))) {
                $record->deviceModel = $pick('deviceModel');
            }
            if (!empty($pick('appVersion'))) {
                $record->appVersion = $pick('appVersion');
            }
            if (!empty($subId)) {
                $record->subscription_id = $subId;
            }
            if (!empty($subIdWeb)) {
                $record->subscription_id_web = $subIdWeb;
            }
            $record->updated_at = Carbon::now();
            $record->save();
            return $record;
        }

        return static::create([
            'userId' => $userId,
            'appId' => $pick('appId', 1),
            'deviceId' => !empty($deviceId) ? $deviceId : ('device-' . $userId),
            'fcmToken' => $fcmToken ?: null,
            'deviceLocation' => $pick('deviceLocation'),
            'deviceManufacturer' => $pick('deviceManufacturer'),
            'deviceModel' => $pick('deviceModel'),
            'appVersion' => $pick('appVersion'),
            'subscription_id' => $subId ?: null,
            'subscription_id_web' => $subIdWeb ?: null,
        ]);
    }
}
