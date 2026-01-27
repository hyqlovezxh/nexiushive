import { defineStore } from 'pinia'
import axios from 'axios'

export const useRtmpStore = defineStore('rtmp', {
    state: () => ({
        // ApiSecret 使用ApiSecret作为Bearer Token，用于访问OpenAPI
        apiSecret: 'Bearer srs-v2-faea67d2ef4f451082ccb864a41e1541',
        // 服务器地址
        serverUrl: 'rtmp://117.172.206.47/live/',
        // 推流设备管理
        position: {
            // 船舱
            cabin: {
                // 推流密钥
                streamKey: '838ba37c736b',
                // 推流密钥
                secret: '319D3B07D4AE4038',
            },
            // 飞行器
            drone: {
                // 推流密钥
                streamKey: 'a15fa65e0d43',
                // 推流密钥
                secret: '47694CC6ACAD4299',
            },
        },
        // 当前推流设备
        currentPosition: 'cabin',
        // 是否开启了云端算法
        isCloudAlgorithm: false,
        // 云端算法数据
        cloudAlgorithmData: <any>[],
    }),
    getters: {
        // 推流地址
        rtmpUrl: (state) => {
            return state.serverUrl + state.position[state.currentPosition].streamKey + '?secret=' + state.position[state.currentPosition].secret
        },
        // 播放地址
        playUrl: (state) => {
            return `${import.meta.env.VITE_AXIOS_RTMP_URL}${state.position[state.currentPosition].streamKey}.m3u8`
        },
    },
    actions: {
        // 切换推流设备
        switchPosition(position: 'cabin' | 'drone') {
            this.currentPosition = position
        },
        // 获取推流密钥
        async getRtmpUrl() {
            const res = await axios.post(
                'http://117.172.206.47:20220/terraform/v1/hooks/srs/secret/query',
                {},
                {
                    headers: {
                        Authorization: this.apiSecret,
                    },
                }
            )
            this.secret = res.data.data.publish.publish
            console.log('推流地址:', this.getRtmpUrl)
        },
        // 云端算法
        async setRtmpUrl() {
            // const res = await axios.get('http://fkpy.chuangxing.ren/get?stream_url=' + this.rtmpUrl)
            // console.log('推流地址:', res.data)
            // this.cloudAlgorithmData = res.data
            // const params = new URLSearchParams({
            //     stream_url: this.rtmpUrl,
            // })
            const params = new URLSearchParams({
                stream_url: this.rtmpUrl,
                server: '1',
            })
            // 调接口把推流地址给后端
            const eventSource = new EventSource(`https://fkbushu.chuangxing.ren/api/video_stream/analyze?${params}`)
            // 接收消息
            eventSource.onmessage = (event) => {
                // console.log('收到消息:', event)

                const data = JSON.parse(event.data)
                console.log('收到数据:', data)
                if (data.status || data.content) {
                    this.cloudAlgorithmData.push(data.status || data.content)
                }

                // 检测结束
                if (data.status === '视频捕获结束') {
                    console.log('视频捕获结束')
                    eventSource.close()
                }
            }
        },
    },
})
