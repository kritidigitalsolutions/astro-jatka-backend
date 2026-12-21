<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\UserModel\WaitList;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Services\FCMService;
use App\Services\OneSignalService;

class WaitListController extends Controller
{
    public function addWaitList(Request $req)
    {
        try {
            $astroRecord = DB::table('astrologers')->where('id', '=', $req->astrologerId)->first();
            $userRow = DB::table('users')->where('users.id', '=', $req->userId)
                ->leftJoin('user_device_details', 'user_device_details.userId', '=', 'users.id')
                ->select('users.name', 'users.profile', 'user_device_details.fcmToken')
                ->first();

            $senderName = $req->userName ?: ($userRow->name ?? 'User');
            $senderProfile = $req->profile ?: ($userRow->profile ?? null);
            $senderFcm = $req->userFcmToken ?: ($userRow->fcmToken ?? null);

            $existing = WaitList::where('userId', $req->userId)
                ->where('channelName', $req->channelName)
                ->whereIn('status', ['Pending', 'InActive', 'Active', ''])
                ->first();

            if ($existing) {
                $waitList = $existing;
            } else {
                $waitList = WaitList::create([
                    'userName' => $senderName,
                    'profile' => $senderProfile,
                    'time' => $req->time ?: '5',
                    'channelName' => $req->channelName,
                    'userId' => $req->userId,
                    'requestType' => $req->requestType ?: 'Audio',
                    'userFcmToken' => $senderFcm,
                    'status' => $req->status ?: 'Pending',
                    'astrologerId' => $req->astrologerId,
                ]);
            }

            $userDeviceDetail = DB::table('user_device_details')
                ->JOIN('astrologers', 'astrologers.userId', '=', 'user_device_details.userId')
                ->WHERE('astrologers.id', '=', $req->astrologerId)
                ->SELECT('user_device_details.*', 'astrologers.userId as astrologerUserId', 'astrologers.name')
                ->get();

            $astroName = $astroRecord ? $astroRecord->name : 'Astrologer';
            $astroTargetUserId = $astroRecord ? $astroRecord->userId : null;

            $reqType = $req->requestType ?: 'Audio';
            $typeMeta = match ($reqType) {
                'Chat' => ['notificationType' => 10, 'title' => 'Receive Chat', 'label' => 'chat request', 'icon' => 'public/notification-icon/chat.png'],
                'Video' => ['notificationType' => 12, 'title' => 'Receive Video Call', 'label' => 'video call request', 'icon' => 'public/notification-icon/video-camera.png'],
                default => ['notificationType' => 11, 'title' => 'Receive Audio Call', 'label' => 'audio call request', 'icon' => 'public/notification-icon/telephone-call.png'],
            };

            $desc = 'Hey ' . $astroName . ', You received a live ' . $typeMeta['label'] . ' from ' . $senderName;

            if ($userDeviceDetail && count($userDeviceDetail) > 0) {
                FCMService::send(
                    $userDeviceDetail,
                    [
                        'title' => $typeMeta['title'],
                        'body' => [
                            'notificationType' => $typeMeta['notificationType'],
                            'call_duration' => 100,
                            'description' => $desc,
                            'icon' => $typeMeta['icon'],
                            'userId' => $req->userId,
                            'userName' => $senderName,
                            'astrologerId' => $req->astrologerId,
                            'channelName' => $req->channelName,
                            'requestType' => $reqType,
                            'waitlistId' => $waitList->id,
                        ],
                    ]
                );

                $userPlayerIds = $userDeviceDetail->pluck('subscription_id')
                    ->merge($userDeviceDetail->pluck('subscription_id_web'))
                    ->filter()
                    ->values()
                    ->toArray();

                if (!empty($userPlayerIds)) {
                    $oneSignalService = new OneSignalService();
                    $oneSignalService->sendNotification($userPlayerIds, [
                        'title' => $typeMeta['title'],
                        'body' => [
                            'notificationType' => $typeMeta['notificationType'],
                            'call_duration' => 100,
                            'description' => $desc,
                            'icon' => $typeMeta['icon'],
                        ],
                    ]);
                }
            }

            if ($astroTargetUserId) {
                DB::table('user_notifications')->insert([
                    'userId' => $astroTargetUserId,
                    'title' => $typeMeta['title'],
                    'description' => $desc,
                    'notificationId' => null,
                    'createdBy' => $astroTargetUserId,
                    'modifiedBy' => $astroTargetUserId,
                    'notification_type' => $typeMeta['notificationType'],
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]);
            }

            return response()->json([
                'message' => 'Add to waitlist successfully',
                'recordList' => $waitList,
                'status' => 200,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getWaitList(Request $req)
    {
        try {
            $waitList = DB::table('waitlist')
                ->where('channelName', '=', $req->channelName)
                ->leftJoin('user_device_details', 'user_device_details.userId', '=', 'waitlist.userId')
                ->leftJoin('users', 'users.id', '=', 'waitlist.userId')
                ->select(
                    'waitlist.*',
                    'user_device_details.subscription_id',
                    'user_device_details.fcmToken',
                    DB::raw('COALESCE(NULLIF(waitlist.profile, ""), users.profile) as resolved_profile')
                )
                ->orderBy('waitlist.id', 'asc')
                ->get()
                ->map(function ($row) {
                    $p = $row->resolved_profile ?? $row->profile;
                    if (!empty($p) && !Str::startsWith($p, ['http://', 'https://'])) {
                        $row->profile = asset(ltrim($p, '/'));
                    } else {
                        $row->profile = $p;
                    }
                    unset($row->resolved_profile);
                    return $row;
                });

            return response()->json([
                'message' => 'Get waitlist successfully',
                'recordList' => $waitList,
                'status' => 200,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function deleteFromWaitList(Request $req)
    {
        try {
            if ($req->id) {
                $waitList = WaitList::find($req->id);
                if ($waitList) {
                    $waitList->delete();
                }
            } elseif ($req->userId && $req->channelName) {
                WaitList::where('userId', $req->userId)
                    ->where('channelName', $req->channelName)
                    ->delete();
            }

            return response()->json([
                'message' => 'Delete waitlist successfully',
                'status' => 200,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function editWaitList(Request $req)
    {
        try {
            $waitList = WaitList::find($req->id);
            if ($waitList) {
                $waitList->status = $req->status;
                $waitList->update();
            }
            return response()->json([
                'message' => 'Get waitlist successfully',
                'recordList' => $waitList,
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }
}
