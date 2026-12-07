<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import type { Attendance, Paginated, Student } from '@/types'

defineOptions({ layout: AppLayout })

interface FlagRow {
    id: number
    type: string
    detail: string
    review_status: 'pending' | 'resolved' | 'dismissed'
    created_at: string
    attendance?: (Attendance & { student?: Student }) | null
}

defineProps<{
    flags: Paginated<FlagRow>
    filter: string
}>()

const updateStatus = (flag: FlagRow, status: 'resolved' | 'dismissed') => {
    router.put(route('flags.update', { flag: flag.id }), {
        review_status: status,
    })
}
</script>

<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Laporan Anomali Scan</h1>
            <p class="text-sm text-gray-500">Tinjau aktivitas scan mencurigakan (scan di luar jam atau jeda terlalu rapat).</p>
        </div>

        <div class="card overflow-hidden p-0">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Jenis</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Siswa</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Detail</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    <tr v-for="f in flags.data" :key="f.id">
                        <td class="px-6 py-4 font-mono text-xs">{{ f.type }}</td>
                        <td class="px-6 py-4">{{ f.attendance?.student?.name ?? '-' }}</td>
                        <td class="px-6 py-4 text-gray-600">{{ f.detail }}</td>
                        <td class="px-6 py-4">
                            <span :class="f.review_status === 'pending' ? 'badge-yellow' : 'badge-green'">
                                {{ f.review_status }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right space-x-2">
                            <button
                                v-if="f.review_status === 'pending'"
                                class="text-green-600 hover:underline"
                                @click="updateStatus(f, 'resolved')"
                            >
                                Tandai Selesai
                            </button>
                            <button
                                v-if="f.review_status === 'pending'"
                                class="text-gray-500 hover:underline"
                                @click="updateStatus(f, 'dismissed')"
                            >
                                Abaikan
                            </button>
                        </td>
                    </tr>
                    <tr v-if="flags.data.length === 0">
                        <td colspan="5" class="px-6 py-8 text-center text-gray-500">Tidak ada flag anomali.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
