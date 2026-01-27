<?php
/**
 * 视频流分析接口
 */

namespace app\api\controller;

use app\common\VideoStreamAnalyzer;
use think\Response;

class VideoStream
{
    /**
     * 分析视频流 - SSE 流式返回
     * GET /api/video_stream/analyze?stream_url=xxx&text=xxx&interval=3
     * 
     * @param stream_url 视频流地址
     * @param text 自定义提示词（可选）
     * @param callback_url 回调地址（可选）
     * @param interval 抽帧间隔秒数，默认3秒
     */
    public function analyze()
    {
        $streamUrl = input('get.stream_url', '');
        $text = input('get.text', '');
        $apiKey = env('DASHSCOPE_API_KEY', '');
        $callbackUrl = input('get.callback_url', 'http://ylz.chuangxing.ren/api/alarm/receive');
        $interval = (int)input('get.interval', 3); // 抽帧间隔（秒）
        
        // 限制间隔范围 1-30 秒
        $interval = max(1, min(30, $interval));

        // 生成任务ID，用于停止任务
        $taskId = md5($streamUrl . time() . uniqid());

        // SSE 流式响应
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        // 返回任务ID
        echo "data: " . json_encode(['task_id' => $taskId, 'interval' => $interval], JSON_UNESCAPED_UNICODE) . "\n\n";
        ob_flush();
        flush();

        $analyzer = new VideoStreamAnalyzer($apiKey, 'qwen-vl-plus', $callbackUrl, $interval);

        foreach ($analyzer->parse($streamUrl, $text, $taskId) as $data) {
            echo "data: " . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n\n";
            ob_flush();
            flush();
        }

        exit;
    }

    /**
     * 停止视频流分析任务
     * POST /api/video_stream/stop
     * body: { "task_id": "xxx" }
     */
    public function stop()
    {
        $taskId = input('post.task_id', '') ?: input('get.task_id', '');
        
        if (empty($taskId)) {
            return json(['code' => 400, 'msg' => 'task_id不能为空']);
        }

        $stopFile = runtime_path('frames/' . $taskId . '.stop');
        file_put_contents($stopFile, time());

        return json(['code' => 200, 'msg' => '停止信号已发送', 'task_id' => $taskId]);
    }

    /**
     * 单帧图片分析
     * POST /api/video_stream/analyze_frame
     * body: { "image": "base64...", "text": "..." }
     */
    public function analyzeFrame()
    {
        $image = input('post.image', '');
        $text = input('post.text', '');
        $callbackUrl = input('post.callback_url', 'http://ylz.chuangxing.ren/api/alarm/receive');

        if (empty($image)) {
            return json(['code' => 400, 'msg' => 'image不能为空']);
        }

        $apiKey = env('DASHSCOPE_API_KEY', '');
        $analyzer = new VideoStreamAnalyzer($apiKey, 'qwen-vl-plus', $callbackUrl);

        // 直接调用大模型
        $result = $this->callVisionModelDirect($apiKey, $image, $text ?: $this->getDefaultPrompt());

        if (empty($result)) {
            return json(['code' => 500, 'msg' => '识别失败']);
        }

        // 解析结果
        $data = json_decode($result, true);
        $response = [
            'code' => 200,
            'raw' => $result,
            'parsed' => $data
        ];

        // 如果识别到目标，回调
        if (is_array($data) && !empty($data['name'])) {
            $callbackData = [
                'appeal_type' => $data['name'] === '发现人物闯入' ? '人脸识别与追踪' : '垃圾检测',
                'content' => $data['content'] ?? '',
                'image' => $image
            ];
            $this->sendCallback($callbackUrl, $callbackData);
            $response['callback_sent'] = true;
        }

        return json($response);
    }

    /**
     * 调用视觉大模型（OpenAI 兼容模式）
     */
    private function callVisionModelDirect(string $apiKey, string $base64Image, string $prompt): string
    {
        $url = 'https://dashscope.aliyuncs.com/compatible-mode/v1/chat/completions';

        $data = [
            'model' => 'qwen-vl-plus',
            'messages' => [
                [
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => 'image_url',
                            'image_url' => [
                                'url' => 'data:image/jpeg;base64,' . $base64Image
                            ]
                        ],
                        [
                            'type' => 'text',
                            'text' => $prompt
                        ]
                    ]
                ]
            ]
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ]
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        if ($response) {
            $result = json_decode($response, true);
            return $result['choices'][0]['message']['content'] ?? '';
        }

        return '';
    }

    /**
     * 发送回调
     */
    private function sendCallback(string $url, array $data): void
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json']
        ]);
        curl_exec($ch);
        curl_close($ch);
    }

    private function getDefaultPrompt(): string
    {
        return '如图，需要你帮我识别一下图中是否有人 和 是否有垃圾漂浮物，我需要你按照json格式给我返回，第一，我需要一个content来存储你直接返回给我的内容，即 是否有人和垃圾漂浮物，第二，我要你按照key=name，如果有人，则返回发现人物闯入，如果有垃圾漂浮物，返回识别到垃圾漂浮物';
    }
}
