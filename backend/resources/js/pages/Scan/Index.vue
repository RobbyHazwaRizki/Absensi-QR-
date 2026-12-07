<script setup lang="ts">
import { ref, onMounted, onBeforeUnmount } from 'vue'
import jsQR from 'jsqr'
import AppLayout from '@/layouts/AppLayout.vue'
import type { Attendance, Class as SchoolClass, Student } from '@/types'

defineOptions({ layout: AppLayout })

interface StudentWithClass extends Student {
    school_class?: SchoolClass
}

interface ScanAttendance extends Attendance {
    student?: StudentWithClass
}

interface ScanResponse {
    success: boolean
    message: string
    student?: StudentWithClass
    attendance?: ScanAttendance
    verification_status?: string
}

const props = defineProps<{
    recentScans: ScanAttendance[]
}>()

const recentScans = ref<ScanAttendance[]>(props.recentScans)
const manualMode = ref<'qr_token' | 'nis'>('qr_token')
const manualInput = ref('')
const isSubmitting = ref(false)
const lastResult = ref<ScanResponse | null>(null)

// Offline queue (F17)
const OFFLINE_KEY = 'absensi_offline_scans'
const isOnline = ref(typeof navigator !== 'undefined' ? navigator.onLine : true)
const offlineQueue = ref<Array<{ qr_token?: string; nis?: string; scanned_at: string }>>(
    typeof localStorage !== 'undefined'
        ? JSON.parse(localStorage.getItem(OFFLINE_KEY) || '[]')
        : []
)
const isSyncing = ref(false)

const saveQueue = () => {
    if (typeof localStorage !== 'undefined') {
        localStorage.setItem(OFFLINE_KEY, JSON.stringify(offlineQueue.value))
    }
}

const syncOfflineQueue = async () => {
    if (!offlineQueue.value.length || isSyncing.value || !isOnline.value) return
    isSyncing.value = true
    try {
        const { data } = await window.axios.post<{ synced: number; failed: number }>(route('scan.sync'), {
            scans: offlineQueue.value,
        })
        offlineQueue.value = []
        saveQueue()
        lastResult.value = {
            success: true,
            message: `Sinkronisasi offline selesai: ${data.synced} berhasil, ${data.failed} gagal.`,
        }
    } catch {
        // Keep queue for next retry
    } finally {
        isSyncing.value = false
    }
}

const handleOnline = () => {
    isOnline.value = true
    syncOfflineQueue()
}
const handleOffline = () => {
    isOnline.value = false
}

onMounted(() => {
    window.addEventListener('online', handleOnline)
    window.addEventListener('offline', handleOffline)
})

// Camera state
const videoRef = ref<HTMLVideoElement | null>(null)
const isCameraActive = ref(false)
const cameraError = ref<string | null>(null)
let mediaStream: MediaStream | null = null
let scanTimer: number | null = null
let lastScannedCode = ''
let lastScannedAt = 0

const submitScan = async (payload: { qr_token?: string; nis?: string }) => {
    if (isSubmitting.value) return

    if (!isOnline.value) {
        offlineQueue.value.push({ ...payload, scanned_at: new Date().toISOString() })
        saveQueue()
        lastResult.value = {
            success: true,
            message: `Mode offline: scan disimpan ke antrean (${offlineQueue.value.length} menunggu sinkronisasi).`,
        }
        manualInput.value = ''
        return
    }

    isSubmitting.value = true

    try {
        const { data } = await window.axios.post<ScanResponse>(route('scan.store'), payload)
        lastResult.value = data
        if (data.attendance) {
            recentScans.value = [
                data.attendance,
                ...recentScans.value.filter((a) => a.id !== data.attendance?.id),
            ].slice(0, 25)
        }
        manualInput.value = ''
    } catch (error: unknown) {
        const err = error as { response?: { data?: ScanResponse } }
        if (err.response?.data) {
            lastResult.value = err.response.data
        } else {
            lastResult.value = {
                success: false,
                message: 'Terjadi kesalahan jaringan saat memproses scan.',
            }
        }
    } finally {
        isSubmitting.value = false
    }
}

const handleManualSubmit = () => {
    const value = manualInput.value.trim()
    if (!value) return

    if (manualMode.value === 'qr_token') {
        submitScan({ qr_token: value })
    } else {
        submitScan({ nis: value })
    }
}

const stopCamera = () => {
    if (scanTimer !== null) {
        window.clearInterval(scanTimer)
        scanTimer = null
    }
    if (mediaStream) {
        mediaStream.getTracks().forEach((track) => track.stop())
        mediaStream = null
    }
    if (videoRef.value) {
        videoRef.value.srcObject = null
    }
    isCameraActive.value = false
}

const startCamera = async () => {
    cameraError.value = null

    if (!navigator.mediaDevices?.getUserMedia) {
        cameraError.value = 'Browser tidak mendukung akses kamera. Gunakan input manual di bawah.'
        return
    }

    try {
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'environment' },
        })

        if (videoRef.value) {
            videoRef.value.srcObject = mediaStream
            await videoRef.value.play()
        }

        isCameraActive.value = true

        const canvas = document.createElement('canvas')
        const ctx = canvas.getContext('2d', { willReadFrequently: true })

        scanTimer = window.setInterval(async () => {
            if (!videoRef.value || videoRef.value.readyState < 2 || isSubmitting.value || !ctx) return
            const width = videoRef.value.videoWidth
            const height = videoRef.value.videoHeight
            if (!width || !height) return

            canvas.width = width
            canvas.height = height
            ctx.drawImage(videoRef.value, 0, 0, width, height)

            const imageData = ctx.getImageData(0, 0, width, height)
            const qr = jsQR(imageData.data, width, height, { inversionAttempts: 'attemptBoth' })
            const code = qr?.data?.trim()
            if (!code) return

            const now = Date.now()
            if (code === lastScannedCode && now - lastScannedAt < 3000) {
                return
            }

            lastScannedCode = code
            lastScannedAt = now
            await submitScan({ qr_token: code })
        }, 250)
    } catch {
        cameraError.value = 'Gagal mengakses kamera. Pastikan izin kamera diberikan.'
        stopCamera()
    }
}

onBeforeUnmount(() => {
    stopCamera()
    window.removeEventListener('online', handleOnline)
    window.removeEventListener('offline', handleOffline)
})

const statusBadgeClass = (status?: string) => {
    switch (status) {
        case 'hadir':
            return 'badge-green'
        case 'terlambat':
            return 'badge-yellow'
        case 'izin':
        case 'sakit':
            return 'badge-blue'
        default:
            return 'badge-red'
    }
}
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Scan QR Absensi</h1>
                <p class="text-sm text-gray-500">Arahkan kamera ke kartu QR siswa, lalu cocokkan foto di layar dengan siswa.</p>
            </div>
            <div class="flex items-center gap-2">
                <span :class="isOnline ? 'badge-green' : 'badge-yellow'">
                    {{ isOnline ? '🟢 Online' : '🟡 Offline' }}
                </span>
                <button
                    v-if="offlineQueue.length > 0"
                    type="button"
                    class="btn-secondary text-xs"
                    :disabled="!isOnline || isSyncing"
                    @click="syncOfflineQueue"
                >
                    🔄 Sinkronkan ({{ offlineQueue.length }})
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Left: Scanner & Manual Fallback -->
            <div class="card space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Pemindai QR</h2>
                    <button
                        v-if="!isCameraActive"
                        type="button"
                        class="btn-primary"
                        @click="startCamera"
                    >
                        📷 Aktifkan Kamera
                    </button>
                    <button
                        v-else
                        type="button"
                        class="btn-danger"
                        @click="stopCamera"
                    >
                        ⏹ Matikan Kamera
                    </button>
                </div>

                <div class="relative aspect-video w-full overflow-hidden rounded-lg border border-gray-200 bg-gray-900 flex items-center justify-center">
                    <video
                        ref="videoRef"
                        class="h-full w-full object-cover"
                        muted
                        playsinline
                    />
                    <div v-if="!isCameraActive" class="absolute inset-0 flex flex-col items-center justify-center text-gray-400 p-4 text-center">
                        <span class="text-4xl mb-2">📷</span>
                        <p class="text-sm">Kamera belum aktif. Klik "Aktifkan Kamera" atau gunakan input manual di bawah.</p>
                    </div>
                </div>

                <p v-if="cameraError" class="rounded-md bg-yellow-50 p-3 text-xs text-yellow-800">
                    ⚠️ {{ cameraError }}
                </p>

                <!-- Manual / USB Scanner Input -->
                <form class="border-t border-gray-200 pt-4 space-y-3" @submit.prevent="handleManualSubmit">
                    <div class="flex items-center justify-between">
                        <label class="form-label">Input Manual / Scanner USB</label>
                        <div class="flex gap-2 text-xs">
                            <button
                                type="button"
                                class="rounded px-2 py-1"
                                :class="manualMode === 'qr_token' ? 'bg-primary-100 text-primary-700 font-medium' : 'text-gray-500'"
                                @click="manualMode = 'qr_token'"
                            >
                                Token QR
                            </button>
                            <button
                                type="button"
                                class="rounded px-2 py-1"
                                :class="manualMode === 'nis' ? 'bg-primary-100 text-primary-700 font-medium' : 'text-gray-500'"
                                @click="manualMode = 'nis'"
                            >
                                NIS Siswa
                            </button>
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <input
                            v-model="manualInput"
                            type="text"
                            class="form-input"
                            :placeholder="manualMode === 'qr_token' ? 'Masukkan / scan token AQR-...' : 'Masukkan NIS siswa (contoh: 2026001)'"
                            autofocus
                        />
                        <button type="submit" class="btn-primary whitespace-nowrap" :disabled="isSubmitting">
                            {{ isSubmitting ? 'Memproses...' : 'Catat' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Right: Visual Photo Verification Card -->
            <div class="card flex flex-col justify-between">
                <div>
                    <h2 class="mb-4 text-lg font-semibold">Verifikasi Visual Siswa</h2>

                    <div
                        v-if="lastResult"
                        class="rounded-xl border-2 p-5"
                        :class="lastResult.success ? 'border-green-400 bg-green-50/50' : 'border-red-300 bg-red-50/50'"
                    >
                        <div class="mb-4 flex items-center justify-between gap-2">
                            <span
                                class="rounded-full px-3 py-1 text-xs font-semibold"
                                :class="lastResult.success ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                            >
                                {{ lastResult.success ? '✅ TERCATAT' : '❌ DITOLAK' }}
                            </span>
                            <span v-if="lastResult.attendance" :class="statusBadgeClass(lastResult.attendance.status)">
                                {{ lastResult.attendance.status.toUpperCase() }}
                            </span>
                        </div>

                        <div v-if="lastResult.student" class="flex flex-col sm:flex-row items-center gap-5">
                            <img
                                v-if="lastResult.student.photo_url"
                                :src="lastResult.student.photo_url"
                                :alt="lastResult.student.name"
                                class="h-40 w-32 rounded-xl object-cover border-2 border-white shadow-md"
                            />
                            <div v-else class="flex h-40 w-32 items-center justify-center rounded-xl bg-gray-200 text-2xl font-bold text-gray-500">
                                {{ lastResult.student.name.slice(0, 2).toUpperCase() }}
                            </div>

                            <div class="space-y-1.5 text-center sm:text-left">
                                <p class="text-xl font-bold text-gray-900">{{ lastResult.student.name }}</p>
                                <p class="text-sm font-mono text-gray-600">NIS: {{ lastResult.student.nis }}</p>
                                <p class="text-sm text-gray-700">
                                    Kelas: <strong>{{ lastResult.student.school_class?.name ?? '-' }}</strong>
                                </p>
                                <p v-if="lastResult.attendance?.scan_time" class="text-xs text-gray-500">
                                    Jam scan: <span class="font-mono font-semibold">{{ lastResult.attendance.scan_time }}</span>
                                </p>
                            </div>
                        </div>

                        <p class="mt-4 text-sm font-medium" :class="lastResult.success ? 'text-green-800' : 'text-red-700'">
                            {{ lastResult.message }}
                        </p>
                    </div>

                    <div v-else class="flex h-64 flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 text-center text-gray-400 p-6">
                        <span class="text-4xl mb-2">🪪</span>
                        <p class="text-sm">Foto, nama, dan kelas siswa akan tampil di sini setelah QR dipindai untuk dicocokkan petugas.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Scans Today -->
        <div class="card">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">Scan Hari Ini ({{ recentScans.length }})</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Siswa</th>
                            <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">NIS</th>
                            <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Kelas</th>
                            <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Jam Scan</th>
                            <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr v-for="att in recentScans" :key="att.id">
                            <td class="px-4 py-2 font-medium text-gray-900">{{ att.student?.name ?? '-' }}</td>
                            <td class="px-4 py-2 font-mono text-gray-600">{{ att.student?.nis ?? '-' }}</td>
                            <td class="px-4 py-2 text-gray-600">{{ att.student?.school_class?.name ?? '-' }}</td>
                            <td class="px-4 py-2 font-mono">{{ att.scan_time ?? '-' }}</td>
                            <td class="px-4 py-2">
                                <span :class="statusBadgeClass(att.status)">{{ att.status }}</span>
                            </td>
                        </tr>
                        <tr v-if="recentScans.length === 0">
                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada scan hari ini.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
