<?php

declare(strict_types=1);

namespace App\Modules\Device\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Device\Application\Services\DeviceApplicationService;
use App\Modules\Device\Application\Services\DeviceMerchantUserService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class DeviceController extends Controller
{
    public function __construct(
        private readonly DeviceApplicationService $deviceApplicationService,
        private readonly DeviceMerchantUserService $deviceMerchantUserService,
    ) {
    }

    public function overview(): JsonResponse
    {
        return response()->json(
            $this->deviceApplicationService->overview()
        );
    }

    public function listStoreDevices(Request $request): JsonResponse
    {
        $storeId = (int) ($request->input('store_id', $request->header('X-Store-Id', 0)));

        return ApiResponse::success($this->deviceMerchantUserService->listStoreDevices($storeId, $request->all()));
    }

    public function listRoomDevices(Request $request, int|string|null $roomId = null): JsonResponse
    {
        $storeId = (int) ($request->input('store_id', $request->header('X-Store-Id', 0)));
        $resolvedRoomId = (int) ($request->input('carport_id', $request->input('room_id', $roomId ?? 0)));

        return ApiResponse::success($this->deviceMerchantUserService->listRoomDevices($storeId, $resolvedRoomId));
    }

    public function roomDeviceStatus(Request $request, int|string|null $roomId = null): JsonResponse
    {
        $storeId = (int) ($request->input('store_id', $request->header('X-Store-Id', 0)));
        $resolvedRoomId = (int) ($request->input('carport_id', $request->input('room_id', $roomId ?? 0)));

        return ApiResponse::success($this->deviceMerchantUserService->roomDeviceStatus($storeId, $resolvedRoomId));
    }

    public function openDoor(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->deviceMerchantUserService->openDoorByRoomOrDevice($request->all(), 'device.controller.openDoor'),
            'door open command queued'
        );
    }

    public function turnDevice(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->deviceMerchantUserService->turnDevice($request->all(), 'device.controller.turnDevice'),
            'device command queued'
        );
    }

    public function getPublicDeviceTypes(): JsonResponse
    {
        return ApiResponse::success($this->deviceMerchantUserService->getPublicDeviceTypes());
    }

    public function getPublicDeviceEditDetail(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceMerchantUserService->getDeviceDetail((int) $request->input('id', 0)));
    }

    public function pubDeviceEditSave(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->deviceMerchantUserService->saveDeviceDetail($request->all(), 'public'),
            'device saved'
        );
    }

    public function getAccessControlEditDetail(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceMerchantUserService->getDeviceDetail((int) $request->input('id', 0)));
    }

    public function accessControlEditSave(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->deviceMerchantUserService->saveDeviceDetail($request->all(), 'access'),
            'device saved'
        );
    }

    public function getVideoEditDetail(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceMerchantUserService->getDeviceDetail((int) $request->input('id', 0)));
    }

    public function videoEditSave(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->deviceMerchantUserService->saveDeviceDetail($request->all(), 'monitor'),
            'device saved'
        );
    }

    public function getMonitorEditDetail(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceMerchantUserService->getDeviceDetail((int) $request->input('id', 0)));
    }

    public function monitorEditSave(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->deviceMerchantUserService->saveDeviceDetail($request->all(), 'monitor'),
            'device saved'
        );
    }

    public function getMonitorPlayUrl(Request $request): JsonResponse
    {
        $storeId = (int) ($request->input('store_id', $request->header('X-Store-Id', 0)));
        $monitorId = (int) $request->input('id', $request->input('monitor_id', 0));

        if ($storeId <= 0) {
            return ApiResponse::error(
                120002,
                '缺少门店上下文',
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        if ($monitorId <= 0) {
            return ApiResponse::error(
                120002,
                '监控设备 ID 不能为空',
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $monitor = $this->resolveMonitorRecord($storeId, $monitorId);

        if ($monitor === null) {
            return ApiResponse::error(
                160404,
                '未找到监控设备',
                Response::HTTP_NOT_FOUND,
            );
        }

        $platform = strtolower(trim((string) ($monitor['platform'] ?? 'legacy')));
        $playUrl = trim((string) ($monitor['pull_addr'] ?? ''));
        $expireAt = (int) ($monitor['expired'] ?? 0);

        if ($platform === 'hikcloud') {
            $deviceSerial = trim((string) ($monitor['deviceSerial'] ?? $monitor['device_serial'] ?? ''));
            $channelNo = max(1, (int) ($monitor['channelNo'] ?? $monitor['channel_no'] ?? 1));

            if ($deviceSerial === '') {
                return ApiResponse::error(
                    160422,
                    '海康监控未配置设备序列号',
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                );
            }

            $playType = max(1, min(3, (int) $request->input('play_type', 1)));
            $protocol = (int) $request->input('protocol', $playType === 1 ? 3 : 4);
            if (!in_array($protocol, [2, 3, 4], true)) {
                $protocol = $playType === 1 ? 3 : 4;
            }

            $quality = (int) $request->input('quality', 1);
            if (!in_array($quality, [1, 2], true)) {
                $quality = 1;
            }

            $supportH265 = (int) $request->input('support_h265', 0) === 1 ? 1 : 0;
            $expireSeconds = (int) $request->input('expire_time', 3600);
            if ($expireSeconds < 30) {
                $expireSeconds = 30;
            }
            if ($expireSeconds > 720 * 24 * 3600) {
                $expireSeconds = 720 * 24 * 3600;
            }

            [$startTime, $stopTime] = $this->resolveMonitorPlaybackTimeStrings($request);

            if (in_array($playType, [2, 3], true)) {
                if ($startTime === '' || $stopTime === '') {
                    return ApiResponse::error(
                        160422,
                        '回放模式必须传入 start_time 和 stop_time',
                        Response::HTTP_UNPROCESSABLE_ENTITY,
                    );
                }

                if (!$this->isPlaybackDatetimeStrict($startTime) || !$this->isPlaybackDatetimeStrict($stopTime)) {
                    return ApiResponse::error(
                        160422,
                        '回放时间格式错误，应为 YYYY-MM-DD HH:mm:ss',
                        Response::HTTP_UNPROCESSABLE_ENTITY,
                    );
                }

                if (strtotime($stopTime) < strtotime($startTime)) {
                    return ApiResponse::error(
                        160422,
                        '回放结束时间不能早于开始时间',
                        Response::HTTP_UNPROCESSABLE_ENTITY,
                    );
                }
            }

            $token = $this->getHikCloudAccessToken(true);
            if (($token['access_token'] ?? '') === '') {
                return ApiResponse::error(
                    160503,
                    '海康云 access token 获取失败，请检查配置',
                    Response::HTTP_SERVICE_UNAVAILABLE,
                );
            }

            $requestBody = [
                'deviceSerial' => $deviceSerial,
                'channelNo' => $channelNo,
                'protocol' => $protocol,
                'expireTime' => $expireSeconds,
                'type' => $playType,
                'quality' => $quality,
                'supportH265' => $supportH265,
            ];

            if (in_array($playType, [2, 3], true)) {
                $requestBody['startTime'] = $startTime;
                $requestBody['stopTime'] = $stopTime;
            }

            $apiUrl = 'https://api2.hik-cloud.com/v1/customization/liveStudio/actions/getLiveAddress';
            $httpCode = 0;
            $response = $this->requestHikCloudJson($apiUrl, (string) $token['access_token'], $requestBody, $httpCode);

            if ($httpCode === 401) {
                $token = $this->getHikCloudAccessToken(true, true);
                if (($token['access_token'] ?? '') !== '') {
                    $response = $this->requestHikCloudJson($apiUrl, (string) $token['access_token'], $requestBody, $httpCode);
                }
            }

            if (!is_array($response) || (int) ($response['code'] ?? 0) !== 200 || empty($response['data']['url'])) {
                Log::warning('merchant.monitor.get_play_url_failed', [
                    'store_id' => $storeId,
                    'monitor_id' => $monitorId,
                    'http_code' => $httpCode,
                    'request_body' => $requestBody,
                    'response' => $response,
                ]);

                return ApiResponse::error(
                    160503,
                    (string) ($response['message'] ?? '海康云监控播放地址获取失败'),
                    Response::HTTP_SERVICE_UNAVAILABLE,
                );
            }

            $playUrl = trim((string) ($response['data']['url'] ?? ''));
            $expireAtRaw = $response['data']['expireTime'] ?? null;
            $expireAt = is_numeric($expireAtRaw) ? (int) $expireAtRaw : ((is_string($expireAtRaw) && strtotime($expireAtRaw)) ? (int) strtotime($expireAtRaw) : 0);
        }

        if ($playUrl === '') {
            return ApiResponse::error(
                160404,
                '当前监控未配置可用播放地址',
                Response::HTTP_NOT_FOUND,
            );
        }

        return ApiResponse::success([
            'id' => (int) ($monitor['id'] ?? $monitorId),
            'playUrl' => $playUrl,
            'play_url' => $playUrl,
            'deviceSerial' => (string) ($monitor['deviceSerial'] ?? $monitor['device_serial'] ?? ''),
            'device_serial' => (string) ($monitor['deviceSerial'] ?? $monitor['device_serial'] ?? ''),
            'channelNo' => (int) ($monitor['channelNo'] ?? $monitor['channel_no'] ?? 1),
            'channel_no' => (int) ($monitor['channelNo'] ?? $monitor['channel_no'] ?? 1),
            'provider' => strtoupper($platform === 'hikcloud' ? 'HIKCLOUD' : 'LEGACY'),
            'platform' => $platform,
            'expireAt' => $expireAt,
            'expire_at' => $expireAt,
            'room_id' => $monitor['room_id'] ?? null,
            'room_name' => (string) ($monitor['room_name'] ?? ''),
            'name' => (string) ($monitor['name'] ?? '监控画面'),
        ]);
    }

    public function getEzvizStreamToken(Request $request): JsonResponse
    {
        $payload = $this->getHikCloudAccessToken(false, (bool) $request->boolean('refresh'));

        if ($payload->getStatusCode() !== Response::HTTP_OK) {
            return $payload;
        }

        $content = $payload->getData(true);
        $token = is_array($content) ? ($content['data']['access_token'] ?? '') : '';
        $expireAt = is_array($content) ? (int) ($content['data']['expire_at'] ?? 0) : 0;

        return ApiResponse::success([
            'token' => $token,
            'accessToken' => $token,
            'expireAt' => $expireAt,
            'expire_at' => $expireAt,
        ]);
    }

    private function resolveMonitorRecord(int $storeId, int $monitorId): ?array
    {
        try {
            $deviceDetail = $this->deviceMerchantUserService->getDeviceDetail($monitorId);
            $metadata = is_array($deviceDetail['metadata'] ?? null) ? $deviceDetail['metadata'] : [];
            $raw = is_array($metadata['raw'] ?? null) ? $metadata['raw'] : [];

            $resolvedStoreId = (int) ($deviceDetail['store_id'] ?? $raw['store_id'] ?? 0);
            if ($resolvedStoreId === $storeId && !empty($raw)) {
                return [
                    ...$raw,
                    'id' => $raw['id'] ?? $deviceDetail['id'],
                    'store_id' => $resolvedStoreId,
                    'deviceSerial' => $raw['deviceSerial'] ?? $raw['device_serial'] ?? $deviceDetail['metadata']['deviceSerial'] ?? $deviceDetail['metadata']['device_serial'] ?? '',
                    'channelNo' => $raw['channelNo'] ?? $raw['channel_no'] ?? $deviceDetail['metadata']['channelNo'] ?? $deviceDetail['metadata']['channel_no'] ?? 1,
                    'room_id' => $deviceDetail['room_id'] ?? null,
                    'room_name' => $deviceDetail['room_id'] ? ('Room #' . $deviceDetail['room_id']) : '',
                    'name' => $raw['name'] ?? $deviceDetail['name'] ?? '监控画面',
                    'platform' => $raw['platform'] ?? $this->extractMonitorPlatform($raw, $metadata),
                ];
            }
        } catch (\Throwable $exception) {
            // Fallback to legacy table lookup below.
        }

        $legacy = DB::connection('legacy_mysql')
            ->table('hy_store_jiankong')
            ->where('id', $monitorId)
            ->where('store_id', $storeId)
            ->first();

        if ($legacy === null) {
            return null;
        }

        $row = (array) $legacy;
        $row['platform'] = $row['platform'] ?? $this->extractMonitorPlatform($row);
        $row['room_id'] = $this->resolveLegacyMonitorRoomId($storeId, $row);
        $row['room_name'] = $row['room_id'] ? $this->findLegacyRoomName((int) $row['room_id']) : '';

        return $row;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $metadata
     */
    private function extractMonitorPlatform(array $row, array $metadata = []): string
    {
        $platform = trim((string) ($row['platform'] ?? $metadata['platform'] ?? ''));
        if ($platform !== '') {
            return strtolower($platform);
        }

        $remark = trim((string) ($row['remark'] ?? $metadata['remark'] ?? ''));
        if ($remark !== '' && str_starts_with($remark, '{')) {
            $parsed = json_decode($remark, true);
            if (is_array($parsed) && !empty($parsed['platform'])) {
                return strtolower(trim((string) $parsed['platform']));
            }
        }

        return 'legacy';
    }

    /**
     * @param array<string, mixed> $row
     */
    private function resolveLegacyMonitorRoomId(int $storeId, array $row): ?int
    {
        $deskId = (int) ($row['desk_id'] ?? 0);
        if ($deskId > 0) {
            $direct = DB::connection('legacy_mysql')
                ->table('hy_carport')
                ->where('store_id', $storeId)
                ->where(function ($query) use ($deskId): void {
                    $query->where('id', $deskId)
                        ->orWhere('sort', $deskId);
                })
                ->value('id');

            if ($direct !== null) {
                return (int) $direct;
            }
        }

        $monitorName = trim((string) ($row['name'] ?? ''));
        if ($monitorName !== '') {
            $matched = DB::connection('legacy_mysql')
                ->table('hy_carport')
                ->where('store_id', $storeId)
                ->where('carport_name', $monitorName)
                ->value('id');

            if ($matched !== null) {
                return (int) $matched;
            }
        }

        return null;
    }

    private function findLegacyRoomName(int $roomId): string
    {
        return (string) (DB::connection('legacy_mysql')
            ->table('hy_carport')
            ->where('id', $roomId)
            ->value('carport_name') ?? ('Room #' . $roomId));
    }

    /**
     * @return array<string, mixed>|JsonResponse
     */
    private function getHikCloudAccessToken(bool $inside = false, bool $forceRefresh = false): array|JsonResponse
    {
        $clientId = trim((string) env('HIK_CLOUD_CLIENT_ID', ''));
        $clientSecret = trim((string) env('HIK_CLOUD_CLIENT_SECRET', ''));
        $scope = trim((string) env('HIK_CLOUD_SCOPE', 'app'));

        if ($clientId === '' || $clientSecret === '') {
            if ($inside) {
                return [];
            }

            return ApiResponse::error(
                160503,
                '未配置海康云 client_id / client_secret',
                Response::HTTP_SERVICE_UNAVAILABLE,
            );
        }

        $cacheKey = 'hikcloud_access_token_' . md5($clientId);
        $cacheExpireAtKey = $cacheKey . '_expire_at';
        $cachedToken = Cache::get($cacheKey);
        $cachedExpireAt = (int) Cache::get($cacheExpireAtKey, 0);

        if (!$forceRefresh && is_string($cachedToken) && $cachedToken !== '' && $cachedExpireAt > time() + 60) {
            $result = [
                'access_token' => $cachedToken,
                'expire_at' => $cachedExpireAt,
            ];

            return $inside ? $result : ApiResponse::success($result);
        }

        if ($forceRefresh) {
            Cache::forget($cacheKey);
            Cache::forget($cacheExpireAtKey);
        }

        $response = $this->requestForm(
            'https://api2.hik-cloud.com/oauth/token',
            [
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'grant_type' => 'client_credentials',
                'scope' => $scope === '' ? 'app' : $scope,
            ],
            10,
        );

        if (!is_array($response) || empty($response['access_token'])) {
            Log::warning('merchant.monitor.get_token_failed', ['response' => $response]);

            if ($inside) {
                return [];
            }

            return ApiResponse::error(
                160503,
                '海康云 access token 获取失败',
                Response::HTTP_SERVICE_UNAVAILABLE,
            );
        }

        $expiresIn = max(60, (int) ($response['expires_in'] ?? 0));
        $safeExpiresIn = $expiresIn > 600 ? $expiresIn - 300 : max(60, $expiresIn - 30);
        $expireAt = time() + $safeExpiresIn;

        Cache::put($cacheKey, $response['access_token'], $safeExpiresIn);
        Cache::put($cacheExpireAtKey, $expireAt, $safeExpiresIn);

        $result = [
            'access_token' => (string) $response['access_token'],
            'expire_at' => $expireAt,
            'expires_in' => $expiresIn,
            'scope' => (string) ($response['scope'] ?? ''),
            'token_type' => (string) ($response['token_type'] ?? ''),
        ];

        return $inside ? $result : ApiResponse::success($result);
    }

    private function resolveMonitorPlaybackTimeStrings(Request $request): array
    {
        $start = trim((string) ($request->input('start_time', $request->input('startTime', ''))));
        $stop = trim((string) ($request->input('stop_time', $request->input('stopTime', ''))));

        if (($start === '' || $stop === '') && is_array($request->json()->all())) {
            $payload = $request->json()->all();
            $start = $start === '' ? trim((string) ($payload['start_time'] ?? $payload['startTime'] ?? '')) : $start;
            $stop = $stop === '' ? trim((string) ($payload['stop_time'] ?? $payload['stopTime'] ?? '')) : $stop;
        }

        return [$start, $stop];
    }

    private function isPlaybackDatetimeStrict(string $value): bool
    {
        if ($value === '' || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value)) {
            return false;
        }

        return strtotime($value) !== false;
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function requestHikCloudJson(string $url, string $accessToken, array $body, int &$httpCode = 0): array
    {
        $ch = curl_init($url);
        $payload = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken,
            'accessToken: ' . $accessToken,
            'Content-Length: ' . strlen((string) $payload),
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode((string) $response, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<string, string> $data
     * @return array<string, mixed>
     */
    private function requestForm(string $url, array $data, int $timeout = 8): array
    {
        $ch = curl_init($url);
        $payload = http_build_query($data);

        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded',
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);

        $response = curl_exec($ch);
        curl_close($ch);

        $decoded = json_decode((string) $response, true);
        return is_array($decoded) ? $decoded : [];
    }
}
