<?php

namespace App\Repositories\Eloquents;

use App\Models\FcmNotification;
use App\Models\FcmToken;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 *
 */
class NotificationSystemEloquent
{
    private $devicesIds;

    protected static $instance = null;

    // Notification types constants
    const TYPE_CUSTOMER = 'user';
    const TYPE_ADMIN = 'admin';

    /**
     * Get singleton instance
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // /**
    //  * Send notification to specific receiver or device
    //  */
    // public function sendNotification(
    //     $receiverId,
    //     $actionId,
    //     $action,
    //     $receiverType = self::TYPE_CUSTOMER,
    //     $deviceId = null
    // ) {
    //     try {
    //         $lang = 'en';
    //         if ($receiverType == 'user') {
    //             $user = User::find($receiverId);
    //             if ($user) {
    //                 $lang = $user->lang ?? 'en';
    //             }
    //         }

    //         Log::alert('user lang => ' . $lang);

    //         // Get receiver tokens
    //         $tokens = $this->getReceiverTokens($receiverId, $receiverType, $deviceId);

    //         if (empty($tokens)) {
    //             Log::info('No valid FCM tokens found for notification');
    //             return 'No valid FCM tokens found for notification';
    //             //                return false;
    //         }
    //         $title = __(notification_action_trans() . '.' . $action, [], $lang);

    //         $message = $this->getActionTrans($action, [], $lang);
    //         // Prepare notification data
    //         $data = $this->prepareNotificationData($receiverId, $actionId, $action, $receiverType, $message);

    //         // Store notification in database
    //         $this->create($data);

    //         $data = new \stdClass();

    //         $data->title = $title;

    //         $data->message = $message;

    //         $data->action = $action;

    //         $data->action_id = $actionId;

    //         $data->data = empObj();

    //         // Get translated message if not provided
    //         $badgeCount = $this->getCountUnseen($receiverId);

    //         $dataObject = new \stdClass();
    //         $dataObject->data = $data;

    //         // Send notification
    //         return $this->sendBulkNotificationFCM($tokens, $title, $message, $badgeCount, $dataObject);
    //     } catch (\Exception $e) {
    //         Log::error('Notification send error: ' . $e->getMessage(), [
    //             'receiverId' => $receiverId,
    //             'actionId' => $actionId,
    //             'action' => $action
    //         ]);
    //         return false;
    //     }
    // }

    /**
     * Get receiver tokens based on receiver type
     */
    // protected function getReceiverTokens($receiverId, $receiverType, $deviceId = null)
    // {
    //     if (isset($receiverId)) {
    //         $this->devicesIds = FcmToken::getDevices($receiverId, $receiverType);
    //         $tokens = FcmToken::getReceiverToken($receiverId, $receiverType);
    //     } else {
    //         $this->devicesIds = $deviceId;
    //         $tokens = FcmToken::getReceiverTokenByDevice($deviceId);
    //     }

    //     // Filter and flatten tokens
    //     // $filteredTokens = array_filter($tokens, function ($token) {
    //     //     return !empty($token);
    //     // });

    //     return array_merge($tokens);
    // }

    /**
     * Prepare notification data array
     */
    protected function prepareNotificationData($receiverId, $actionId, $action, $receiverType, $message = null)
    {
        return [
            'receiver_id' => $receiverId,
            'action_id' => $actionId,
            'action' => $action,
            'type' => $receiverType,
            'title' => $message,
        ];
    }

    /**
     * Send bulk notifications to multiple tokens
     */
    public function sendBulkNotificationFCM(array $tokens, $title, $message, $badgeCount, $customData)
    {
        if (empty($tokens)) {
            Log::warning('Attempted to send bulk notification with empty tokens array');
            return false;
        }
        $results = [];
        foreach ($tokens[0] as $token) {
            $payload = $this->buildPayloadForToken($token, $title, $message, $badgeCount, $customData, 'android');
            $results[] = $this->sendToFirebase($payload);
        }

        foreach ($tokens[1] as $token) {
            $payload = $this->buildPayloadForToken($token, $title, $message, $badgeCount, $customData, 'ios');
            $results[] = $this->sendToFirebase($payload);
        }

        return $results;
    }

    /**
     * Send notification to a topic
     */
    public function sendNotificationByTopic($topic, $title, $message, $badgeCount, $customData = [])
    {
        try {
            $payload = $this->buildPayloadForTopic($topic, $title, $message, $badgeCount, $customData);
            return $this->sendToFirebase($payload);
        } catch (\Exception $e) {
            Log::error('Topic notification error: ' . $e->getMessage(), [
                'topic' => $topic,
                'title' => $title
            ]);
            return false;
        }
    }

    /**
     * Build FCM payload for device token
     */
    protected function buildPayloadForToken($token, $title, $message, $badgeCount, $customData, $typeDevice)
    {
        // Android
        $payload['android'] = [
            'message' => [
                'token' => $token,
                'data' => $this->normalizeCustomData($customData),
                'android' => [
                    'notification' => null,
                ],
                'apns' => [
                    'payload' => [
                        'aps' => [
                            'alert' => [
                                'title' => $title,
                                'body' => $message,
                            ],
                            'badge' => $badgeCount,
                            'sound' => 'default', // Android sound
                        ],
                    ],
                ],
            ],
        ];

        // IOS
        $payload['ios'] = [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $message,
                ],
                'data' => $this->normalizeCustomData($customData),
                'apns' => [
                    'payload' => [
                        'aps' => [
                            'alert' => [
                                'title' => $title,
                                'body' => $message,
                            ],
                            'badge' => $badgeCount,
                            'sound' => 'default', // iOS sound
                        ],
                    ],
                ],
            ],
        ];

        return $payload[$typeDevice];
    }

    /**
     * Build FCM payload for topic
     */
    protected function buildPayloadForTopic($topic, $title, $message, $badgeCount, $customData)
    {
        return [
            "message" => [
                "topic" => $topic,
                "notification" => [
                    'body' => $message,
                    'title' => $title,
                ],
                "android" => [
                    "notification" => [
                        "sound" => "default"
                    ]
                ],
                'apns' => [
                    'payload' => [
                        'aps' => [
                            'alert' => [
                                'title' => $title,
                                'body' => $message,
                            ],
                            'badge' => $badgeCount,
                            'sound' => 'default', // iOS sound
                        ],
                    ],
                ],
                "data" => $this->normalizeCustomData($customData),
            ],
        ];
    }

    /**
     * Normalize custom data for FCM payload
     */
    protected function normalizeCustomData($customData)
    {
        if (is_object($customData)) {
            $customData = json_decode(json_encode($customData), true);
        }

        if (empty($customData)) {
            return null;
        }

        return array_map(function ($value) {
            if (is_null($value)) {
                return '';
            } elseif (is_array($value) || is_object($value)) {
                return json_encode($value);
            }
            return (string)$value;
        }, $customData);
    }

    /**
     * Send payload to Firebase
     */
    protected function sendToFirebase($payload)
    {
        $url = 'https://fcm.googleapis.com/v1/projects/speedanswer/messages:send';
        $headers = [
            'Authorization: Bearer ' . $this->getAccessToken(),
            'Content-Type: application/json',
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POST => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
        ]);

        $result = curl_exec($ch);

        if ($result === false) {
            Log::error('FCM Send Error: ' . curl_error($ch));
        } else {
            Log::info('FCM Send Success: ' . $result);
        }

        curl_close($ch);
        return $result;
    }

    /**
     * Get Firebase access token with caching
     */
    protected function getAccessToken()
    {
        $serviceAccountPath = storage_path('app/firebase/speedanswer-firebase-adminsdk-fbsvc-26da6d4b8c.json');
        $serviceAccount = json_decode(file_get_contents($serviceAccountPath), true);

        $now = time();
        $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
        $payload = json_encode([
            'iss' => $serviceAccount['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now,
        ]);

        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));

        openssl_sign("$base64UrlHeader.$base64UrlPayload", $signature, $serviceAccount['private_key'], 'SHA256');
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

        $jwt = "$base64UrlHeader.$base64UrlPayload.$base64UrlSignature";

        $tokenRequest = curl_init();
        curl_setopt_array($tokenRequest, [
            CURLOPT_URL => 'https://oauth2.googleapis.com/token',
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]),
        ]);

        $response = curl_exec($tokenRequest);
        curl_close($tokenRequest);

        $tokenData = json_decode($response, true);
        $accessToken = $tokenData['access_token'] ?? null;

        if ($accessToken) {
            return $accessToken;
        }

        throw new \RuntimeException('Failed to obtain Firebase access token');
    }

    /**
     * Get translated action message
     */
    public function getActionTrans($action, $data, $local = 'en')
    {
        return __('app.notification-message.' . $action, $data, $local);
    }

    public
    function getTitleTrans($action, $data, $local)
    {
        return __(notification_action_trans() . '.' . $action, $data, $local);
    }

    // /**
    //  * Create notification record
    //  */
    // public function create(array $data)
    // {
    //     try {
    //         return FcmNotification::create([
    //             'receiver_id' => $data['receiver_id'],
    //             'action' => $data['action'],
    //             'action_id' => $data['action_id'],
    //             'seen' => false,
    //             'type' => $data['type'],
    //         ]);
    //     } catch (\Exception $e) {
    //         Log::error('Notification create error: ' . $e->getMessage(), $data);
    //         return null;
    //     }
    // }

    // /**
    //  * Get count of unseen notifications
    //  */
    // public function getCountUnseen($receiverId)
    // {
    //     return FcmNotification::where('receiver_id', $receiverId)
    //         ->where('seen', 0)
    //         ->count();
    // }
}
