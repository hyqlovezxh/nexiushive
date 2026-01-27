// 生成随机数
import { getRandomNumber } from '/@/utils/common'

export class Disposition {
    // 机舱
    cabin = {
        appId: import.meta.env.VITE_AGORA_CABIN_APPID,
        channel: import.meta.env.VITE_AGORA_CABIN_CHANNEL,
        token: '',
        uid: `12345`,
    }

    // 飞行器
    drone = {
        appId: import.meta.env.VITE_AGORA_DRONE_APPID,
        channel: import.meta.env.VITE_AGORA_DRONE_CHANNEL,
        token: '',
        uid: `54321`,
    }

    // 默认值与老版本保持一致
    djiDock = {
        gateway_sn: '7CTXN3S00B08GE',
        videoId: '',
        camera_index: '165-0-7',
        video_index: 'normal-0',
    }

    device = {
        device_sn: '1581F6QAD247P00GJZWY',
        camera_index: '80-0-0',
        video_index: 'normal-0',
        videoId: '',
    }

    constructor() {}

    // 根据机场 SN 设置频道（使用固定频道名，与老版本保持一致）
    async setChannelBySn(sn: string) {
        // 设置 gateway_sn
        if (sn) {
            this.djiDock.gateway_sn = sn
        }

        // 使用环境变量中的固定频道名（与老版本保持一致）
        this.drone.channel = import.meta.env.VITE_AGORA_DRONE_CHANNEL || 'drone'
        this.cabin.channel = import.meta.env.VITE_AGORA_CABIN_CHANNEL || 'cabin'

        // 使用固定 UID（与老版本保持一致）
        this.drone.uid = '54321'
        this.cabin.uid = '12345'

        console.log(`声网频道设置: drone=${this.drone.channel}, cabin=${this.cabin.channel}, gateway_sn=${this.djiDock.gateway_sn}`)

        // 获取 Token（每次都刷新，确保 Token 有效）
        await this.refreshTokens()
    }

    // 刷新声网 Token
    async refreshTokens() {
        try {
            const axios = (await import('axios')).default
            const tokenUrl = import.meta.env.VITE_AXIOS_AGORA_URL

            if (!tokenUrl) {
                console.warn('VITE_AXIOS_AGORA_URL 未配置，跳过 Token 刷新')
                return
            }

            // 并行获取两个 Token
            const [cabinResponse, droneResponse] = await Promise.all([
                axios.post(tokenUrl, {
                    channelName: this.cabin.channel,
                    uid: this.cabin.uid,
                    tokenExpireTs: 3600,
                    privilegeExpireTs: 3600,
                    serviceRtc: { enable: true, role: 1 },
                }),
                axios.post(tokenUrl, {
                    channelName: this.drone.channel,
                    uid: this.drone.uid,
                    tokenExpireTs: 3600,
                    privilegeExpireTs: 3600,
                    serviceRtc: { enable: true, role: 1 },
                }),
            ])

            this.cabin.token = cabinResponse.data.data.token
            this.drone.token = droneResponse.data.data.token

            console.log('声网 Token 已刷新:', {
                cabin: { channel: this.cabin.channel, uid: this.cabin.uid, hasToken: !!this.cabin.token },
                drone: { channel: this.drone.channel, uid: this.drone.uid, hasToken: !!this.drone.token },
            })
        } catch (error) {
            console.error('刷新声网 Token 失败:', error)
        }
    }

    // 重置频道设置（用于切换机场时）
    resetChannel() {
        this.cabin.token = ''
        this.drone.token = ''
    }

    // 设置DJI Dock videoId
    setDjiDockVideoId(sn: string) {
        this.djiDock.gateway_sn = sn
        this.djiDock.videoId = `${this.djiDock.gateway_sn}/${this.djiDock.camera_index}/${this.djiDock.video_index}`
    }

    // 设置无人机 videoId
    setDeviceVideoId(sn: string) {
        this.device.device_sn = sn
        this.device.videoId = `${this.device.device_sn}/${this.device.camera_index}/${this.device.video_index}`
    }

    // 获取DJI Dock数据
    getDjiDockData() {
        this.djiDock.videoId = `${this.djiDock.gateway_sn}/${this.djiDock.camera_index}/${this.djiDock.video_index}`
        return {
            url_type: 0,
            url: `channel=${this.cabin.channel}&sn=${this.djiDock.gateway_sn}&token=${encodeURIComponent(this.cabin.token)}&uid=${this.cabin.uid}`,
            video_id: this.djiDock.videoId,
            video_quality: 4,
        }
    }

    // 停止直播
    stopLive(type: string) {
        if (type === 'cabin') {
            return {
                video_id: this.djiDock.videoId,
            }
        } else {
            return {
                video_id: this.device.videoId,
            }
        }
    }

    // 获取DJI Dock数据 rtmp
    getDjiDockRtmpData(url: string) {
        this.djiDock.videoId = `${this.djiDock.gateway_sn}/${this.djiDock.camera_index}/${this.djiDock.video_index}`
        return {
            url_type: 1,
            url,
            video_id: this.djiDock.videoId,
            video_quality: 4,
        }
    }

    // 获取无人机数据 rtmp
    getDeviceRtmpData(url: string) {
        this.device.videoId = `${this.device.device_sn}/${this.device.camera_index}/${this.device.video_index}`
        return {
            url_type: 1,
            url,
            video_id: this.device.videoId,
            video_quality: 4,
        }
    }

    // 无人机的数据
    getDeviceData() {
        this.device.videoId = `${this.device.device_sn}/${this.device.camera_index}/${this.device.video_index}`
        return {
            url_type: 0,
            url: `channel=${this.drone.channel}&sn=${this.device.device_sn}&token=${encodeURIComponent(this.drone.token)}&uid=${this.drone.uid}`,
            video_id: this.device.videoId,
            video_quality: 0, // 0=自适应, 1=流畅, 2=标清, 3=高清, 4=超清
        }
    }

    // 设置飞行器相机索引（根据实际无人机型号设置）
    setDeviceCameraIndex(cameraIndex: string) {
        this.device.camera_index = cameraIndex
        console.log(`飞行器相机索引已设置: ${cameraIndex}`)
    }
}

export const disposition = new Disposition()
