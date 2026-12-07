<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import type { Paginated, User } from '@/types'

defineOptions({ layout: AppLayout })

interface AuditLogRow {
    id: number
    user_id: number | null
    user?: User | null
    action: string
    entity_type: string
    entity_id: number | null
    before: Record<string, unknown> | null
    after: Record<string, unknown> | null
    created_at: string
}

defineProps<{
    logs: Paginated<AuditLogRow>
}>()
</script>

<template>
    <div>
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Audit Log</h1>
            <p class="text-sm text-gray-500">Riwayat seluruh koreksi dan perubahan data absensi.</p>
        </div>

        <div class="card overflow-hidden p-0">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Waktu</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Pengguna</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Aksi</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Sebelum</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Sesudah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    <tr v-for="log in logs.data" :key="log.id">
                        <td class="px-6 py-3 font-mono text-xs text-gray-500">{{ log.created_at }}</td>
                        <td class="px-6 py-3 font-medium text-gray-900">{{ log.user?.name ?? 'Sistem' }}</td>
                        <td class="px-6 py-3"><span class="badge-blue">{{ log.action }}</span></td>
                        <td class="px-6 py-3 font-mono text-xs text-gray-500">
                            {{ log.before ? JSON.stringify(log.before) : '-' }}
                        </td>
                        <td class="px-6 py-3 font-mono text-xs text-gray-700">
                            {{ log.after ? JSON.stringify(log.after) : '-' }}
                        </td>
                    </tr>
                    <tr v-if="logs.data.length === 0">
                        <td colspan="5" class="px-6 py-8 text-center text-gray-500">Belum ada catatan audit log.</td>
                    </tr>
                </tbody>
            </table>

            <div v-if="logs.links.length > 3" class="flex items-center justify-between border-t border-gray-200 bg-gray-50 px-6 py-3">
                <p class="text-xs text-gray-500">Total {{ logs.total }} entri</p>
                <div class="flex gap-1">
                    <template v-for="(link, idx) in logs.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="rounded px-3 py-1 text-xs"
                            :class="link.active ? 'bg-primary-600 text-white' : 'bg-white text-gray-700 border border-gray-300'"
                        >
                            <span v-html="link.label" />
                        </Link>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>
