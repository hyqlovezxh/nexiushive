import { defineStore } from 'pinia'

export const useCockpit = defineStore('cockpit', {
    state: (): any => {
        return {
            // 弹窗
            isShow: false,
            // 当前航线信息
            currentLane: {},
            // 一键起飞任务id
            flightId: localStorage.getItem('flightId') || '',
            // 加载中
            loading: false,
            // 相机当前倍率
            cameraZoom: 1,
            // 无人机是否开机
            isDroneOn: false,
            // 是否进入指令飞行
            isCommandFlight: false,
            // 相机类型
            cameraType: 'wide',
            // 是否一键起飞
            isOneKeyTakeoff: false,
        }
    },
    actions: {
        // 打开弹窗
        open() {
            this.isShow = true
        },
        // 关闭弹窗
        close() {
            this.isShow = false
        },
        // 一键起飞任务id
        setFlightId(id: string) {
            this.flightId = id
        },
        // 加载中
        setLoading(loading: boolean) {
            this.loading = loading
        },
    },
    getters: {},
})
