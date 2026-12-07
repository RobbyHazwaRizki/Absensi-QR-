<script setup lang="ts">
import { useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import type { User } from '@/types'

defineOptions({ layout: AppLayout })

interface ScanDeviceRow {
    id: number
    name: string
    device_token: string
    is_active: boolean
    last_used_at: string | null
    registrar?: User | null
}

defineProps<{
    devices: ScanDeviceRow[]
}>()

const form = useForm({
    name: '',
})

const submit = () => {
    form.post(route('scan-devices.store'), {
        onSuccess: () => form.reset(),
    })
}

const toggleDevice = (device: ScanDeviceRow) => {
    router.put(route('scan-devices.update', { scan_device: device.id }), {
        is_active: !device.is_active,
    })
}

const deleteDevice = (device: ScanDeviceRow) => {
    if (!confirm(`Hapus perangkat ${device.name}?`)) return
    router.delete(route('scan-devices.destroy', { scan_device: device.id }))
}
</script>

<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Perangkat Scan Terdaftar</h1>
            <p class="text-sm text-gray-500">Kelola perangkat resmi yang diizinkan melakukan scan absensi.</p>
        </div>

        <form class="card flex flex-wrap items-end gap-4" @submit.prevent="submit">
            <div class="flex-1 min-w-[220px]">
                <label class="form-label">Nama Perangkat Baru</label>
                <input v-model="form.name" type="text" class="form-input mt-1" placeholder="contoh: Tablet Pos Gerbang Utama" required />
            </div>
            <button type="submit" class="btn-primary" :disabled="form.processing">+ Daftarkan Perangkat</button>
        </form>

        <div class="card overflow-hidden p-0">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Nama Perangkat</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Token Perangkat</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    <tr v-for="d in devices" :key="d.id">
                        <td class="px-6 py-4 font-medium text-gray-900">{{ d.name }}</td>
                        <td class="px-6 py-4 font-mono text-xs text-gray-600">{{ d.device_token }}</td>
                        <td class="px-6 py-4">
                            <span :class="d.is_active ? 'badge-green' : 'badge-gray'">
                                {{ d.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right space-x-3">
                            <button class="text-primary-600 hover:underline" @click="toggleDevice(d)">
                                {{ d.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                            <button class="text-red-600 hover:underline" @click="deleteDevice(d)">Hapus</button>
                        </td>
                    </tr>
                    <tr v-if="devices.length === 0">
                        <td colspan="4" class="px-6 py-8 text-center text-gray-500">Belum ada perangkat terdaftar.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
