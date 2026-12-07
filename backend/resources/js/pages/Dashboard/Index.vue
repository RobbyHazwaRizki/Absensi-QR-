<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import type { PageProps } from '@/types'

defineOptions({ layout: AppLayout })

defineProps<{
    stats: {
        hadir: number
        terlambat: number
        alpa: number
        izin_sakit: number
        total_siswa: number
        persentase_hadir: number
    }
    trend?: Array<{
        date: string
        label: string
        hadir: number
        terlambat: number
        alpa: number
    }>
    today: string
}>()

const page = usePage<PageProps>()
const userRole = computed(() => page.props.auth.user?.role ?? '')

const quickActions = computed(() => {
    const actions = [
        {
            title: 'Mulai Scan',
            description: 'Buka halaman scan QR',
            href: route('scan.index'),
            icon: '📷',
            roles: ['admin', 'petugas_scan'],
        },
        {
            title: 'Daftar Absensi',
            description: 'Lihat & koreksi data',
            href: route('attendances.index'),
            icon: '📋',
            roles: ['admin', 'wali_kelas'],
        },
        {
            title: 'Laporan',
            description: 'Ekspor rekap',
            href: route('reports.index'),
            icon: '📊',
            roles: ['admin', 'wali_kelas'],
        },
    ]

    return actions.filter((action) => action.roles.includes(userRole.value))
})
</script>

<template>
    <div>
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
            <p class="text-sm text-gray-500">Rekap kehadiran hari ini — {{ today }}</p>
        </div>

        <!-- Stats grid -->
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 mb-8">
            <div class="card text-center">
                <p class="text-3xl font-bold text-green-600">{{ stats.hadir }}</p>
                <p class="mt-1 text-sm text-gray-500">Hadir</p>
            </div>
            <div class="card text-center">
                <p class="text-3xl font-bold text-yellow-500">{{ stats.terlambat }}</p>
                <p class="mt-1 text-sm text-gray-500">Terlambat</p>
            </div>
            <div class="card text-center">
                <p class="text-3xl font-bold text-red-600">{{ stats.alpa }}</p>
                <p class="mt-1 text-sm text-gray-500">Alpa</p>
            </div>
            <div class="card text-center">
                <p class="text-3xl font-bold text-blue-500">{{ stats.izin_sakit }}</p>
                <p class="mt-1 text-sm text-gray-500">Izin / Sakit</p>
            </div>
        </div>

        <!-- Progress bar -->
        <div class="card mb-8">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-medium text-gray-700">Tingkat Kehadiran Hari Ini</span>
                <span class="text-sm font-bold text-primary-600">{{ stats.persentase_hadir }}%</span>
            </div>
            <div class="h-3 w-full rounded-full bg-gray-200">
                <div
                    class="h-3 rounded-full bg-primary-500 transition-all duration-500"
                    :style="{ width: `${stats.persentase_hadir}%` }"
                />
            </div>
            <p class="mt-2 text-xs text-gray-400">{{ stats.hadir + stats.terlambat }} dari {{ stats.total_siswa }} siswa hadir</p>
        </div>

        <!-- 7-Day Trend Chart -->
        <div v-if="trend?.length" class="card mb-8">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-semibold text-gray-900">Tren Kehadiran 7 Hari Terakhir</h2>
                <div class="flex gap-4 text-xs text-gray-500">
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-green-500" /> Hadir</span>
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-yellow-400" /> Terlambat</span>
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-red-500" /> Alpa</span>
                </div>
            </div>
            <div class="grid grid-cols-7 gap-3 items-end h-36 pt-4">
                <div v-for="day in trend" :key="day.date" class="flex flex-col items-center gap-1 h-full justify-end">
                    <div class="flex w-full max-w-[36px] flex-col-reverse overflow-hidden rounded-t bg-gray-100 h-24">
                        <div
                            class="bg-green-500 transition-all"
                            :style="{ height: `${stats.total_siswa > 0 ? (day.hadir / stats.total_siswa) * 100 : 0}%` }"
                            :title="`Hadir: ${day.hadir}`"
                        />
                        <div
                            class="bg-yellow-400 transition-all"
                            :style="{ height: `${stats.total_siswa > 0 ? (day.terlambat / stats.total_siswa) * 100 : 0}%` }"
                            :title="`Terlambat: ${day.terlambat}`"
                        />
                        <div
                            class="bg-red-500 transition-all"
                            :style="{ height: `${stats.total_siswa > 0 ? (day.alpa / stats.total_siswa) * 100 : 0}%` }"
                            :title="`Alpa: ${day.alpa}`"
                        />
                    </div>
                    <span class="text-[11px] text-gray-500">{{ day.label }}</span>
                </div>
            </div>
        </div>

        <!-- Quick actions -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <Link
                v-for="action in quickActions"
                :key="action.title"
                :href="action.href"
                class="card flex items-center gap-4 hover:border-primary-300 hover:shadow-md transition-all cursor-pointer"
            >
                <span class="text-3xl">{{ action.icon }}</span>
                <div>
                    <p class="font-semibold">{{ action.title }}</p>
                    <p class="text-xs text-gray-500">{{ action.description }}</p>
                </div>
            </Link>
        </div>
    </div>
</template>
