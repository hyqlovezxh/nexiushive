<?php

namespace app\api\controller;

use app\common\controller\Api;
use think\facade\Config;

/**
 * 声网 Token 生成服务
 * 用于虚拟座舱直播功能
 */
class AgoraToken extends Api
{
    protected $noNeedLogin = ['generate'];
    protected $noNeedPermission = ['*'];

    /**
     * 生成 RTC Token
     * POST /api/agora_token/generate
     * 
     * 请求参数：
     * - channelName: 频道名
     * - uid: 用户 ID
     * - tokenExpireTs: Token 过期时间（秒）
     * - privilegeExpireTs: 权限过期时间（秒）
     * - serviceRtc: RTC 服务配置 { enable: true, role: 1 }
     * 
     * 响应格式：
     * {
     *   "code": 0,
     *   "data": {
     *     "token": "007eJx..."
     *   }
     * }
     */
    public function generate()
    {
        $channelName = $this->request->post('channelName', '');
        $uid = $this->request->post('uid', '0');
        $tokenExpireTs = $this->request->post('tokenExpireTs', 3600);
        $privilegeExpireTs = $this->request->post('privilegeExpireTs', 3600);
        $serviceRtc = $this->request->post('serviceRtc', []);

        if (empty($channelName)) {
            $this->error('频道名不能为空');
        }

        // 从配置文件读取 App ID 和 App Certificate
        $appId = Config::get('agora.app_id', '');
        $appCertificate = Config::get('agora.app_certificate', '');

        if (empty($appId) || empty($appCertificate)) {
            $this->error('声网配置未设置，请在 config/agora.php 中配置 APP_ID 和 APP_CERTIFICATE');
        }

        try {
            // 生成 Token
            $token = $this->buildToken(
                $appId,
                $appCertificate,
                $channelName,
                $uid,
                $tokenExpireTs,
                $privilegeExpireTs,
                $serviceRtc
            );

            $this->success('Token 生成成功', [
                'token' => $token,
                'channelName' => $channelName,
                'uid' => $uid,
                'expireAt' => time() + $tokenExpireTs,
            ]);
        } catch (\Exception $e) {
            $this->error('Token 生成失败: ' . $e->getMessage());
        }
    }

    /**
     * 构建 RTC Token
     * 
     * 注意：这是简化版实现，生产环境建议使用声网官方 PHP SDK
     * composer require agora/rtc-token-builder
     * 
     * 如果已安装官方 SDK，可以替换为：
     * use Agora\RtcTokenBuilder;
     * return RtcTokenBuilder::buildTokenWithUid($appId, $appCertificate, $channelName, $uid, $role, $privilegeExpiredTs);
     */
    private function buildToken(
        string $appId,
        string $appCertificate,
        string $channelName,
        string $uid,
        int $tokenExpireTs,
        int $privilegeExpireTs,
        array $serviceRtc
    ): string {
        // 检查是否安装了官方 SDK
        if (class_exists('\Agora\RtcTokenBuilder')) {
            // 使用官方 SDK
            $role = $serviceRtc['role'] ?? 1; // 1=主播, 2=观众
            $privilegeExpiredTs = time() + $privilegeExpireTs;
            
            return \Agora\RtcTokenBuilder::buildTokenWithUid(
                $appId,
                $appCertificate,
                $channelName,
                intval($uid),
                $role,
                $privilegeExpiredTs
            );
        }

        // 如果没有安装官方 SDK，返回错误提示
        throw new \Exception('请安装声网官方 PHP SDK: composer require agora/rtc-token-builder');
    }

    /**
     * 批量生成 Token（用于同时获取机舱和飞行器 Token）
     * POST /api/agora_token/batch_generate
     */
    public function batchGenerate()
    {
        $requests = $this->request->post('requests', []);

        if (empty($requests) || !is_array($requests)) {
            $this->error('请求参数格式错误');
        }

        $appId = Config::get('agora.app_id', '');
        $appCertificate = Config::get('agora.app_certificate', '');

        if (empty($appId) || empty($appCertificate)) {
            $this->error('声网配置未设置');
        }

        $results = [];

        try {
            foreach ($requests as $key => $req) {
                $channelName = $req['channelName'] ?? '';
                $uid = $req['uid'] ?? '0';
                $tokenExpireTs = $req['tokenExpireTs'] ?? 3600;
                $privilegeExpireTs = $req['privilegeExpireTs'] ?? 3600;
                $serviceRtc = $req['serviceRtc'] ?? [];

                if (empty($channelName)) {
                    continue;
                }

                $token = $this->buildToken(
                    $appId,
                    $appCertificate,
                    $channelName,
                    $uid,
                    $tokenExpireTs,
                    $privilegeExpireTs,
                    $serviceRtc
                );

                $results[$key] = [
                    'token' => $token,
                    'channelName' => $channelName,
                    'uid' => $uid,
                ];
            }

            $this->success('批量生成成功', $results);
        } catch (\Exception $e) {
            $this->error('批量生成失败: ' . $e->getMessage());
        }
    }
}
