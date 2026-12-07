<script setup lang="ts">
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import type { Class as SchoolClass } from '@/types'

defineOptions({ layout: AppLayout })

interface RecapRow {
    student_id: number
    nis: string
    name: string
    class_name: string
    hadir: number
    terlambat: number
    izin: number
    sakit: number
    alpa: number
    total: number
}

const props = defineProps<{
    rows: RecapRow[]
    classes: SchoolClass[]
    filters: {
        from: string
        to: string
        class_id: number | null
    }
}>()

const from = ref(props.filters.from)
const to = ref(props.filters.to)
const classId = ref<string | number>(props.filters.class_id ?? '')

const applyFilters = () => {
    router.get(
        route('reports.index'),
        {
            from: from.value,
            to: to.value,
            class_id: classId.value || undefined,
        },
        { preserveState: true, replace: true }
    )
}

const exportUrl = (format: 'xlsx' | 'pdf') => {
    return route('reports.export', {
        format,
        from: from.value,
        to: to.value,
        class_id: classId.value || undefined,
    })
}

const totals = computed(() => {
    return props.rows.reduce(
        (acc, r) => {
            acc.hadir += r.hadir
            acc.terlambat += r.terlambat
            acc.izin += r.izin
            acc.sakit += r.sakit
            acc.alpa += r.alpa
            return acc
        },
        { hadir: 0, terlambat: 0, izin: 0, sakit: 0, alpa: 0 }
    )
})
</script>

<template>
    <div>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Rekap &amp; Ekspor Absensi</h1>
                <p class="text-sm text-gray-500">Lihat rekap kehadiran per periode dan ekspor ke Excel atau PDF.</p>
            </div>
            <div class="flex gap-2">
                <a :href="exportUrl('xlsx')" class="btn-secondary">📊 Ekspor Excel</a>
                <a :href="exportUrl('pdf')" class="btn-primary">📄 Ekspor PDF</a>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-6">
            <form class="grid grid-cols-1 gap-4 sm:grid-cols-4" @submit.prevent="applyFilters">
                <div>
                    <label class="form-label text-xs">Dari Tanggal</label>
                    <input v-model="from" type="date" class="form-input mt-1" />
                </div>
                <div>
                    <label class="form-label text-xs">Sampai Tanggal</label>
                    <input v-model="to" type="date" class="form-input mt-1" />
                </div>
                <div>
                    <label class="form-label text-xs">Kelas</label>
                    <select v-model="classId" class="form-input mt-1">
                        <option value="">Semua Kelas</option>
                        <option v-for="cls in classes" :key="cls.id" :value="cls.id">{{ cls.name }}</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-primary w-full">Tampilkan Rekap</button>
                </div>
            </form>
        </div>

        <!-- Summary -->
        <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-5">
            <div class="card text-center py-4">
                <p class="text-2xl font-bold text-green-600">{{ totals.hadir }}</p>
                <p class="text-xs text-gray-500">Hadir</p>
            </div>
            <div class="card text-center py-4">
                <p class="text-2xl font-bold text-yellow-500">{{ totals.terlambat }}</p>
                <p class="text-xs text-gray-500">Terlambat</p>
            </div>
            <div class="card text-center py-4">
                <p class="text-2xl font-bold text-blue-500">{{ totals.izin }}</p>
                <p class="text-xs text-gray-500">Izin</p>
            </div>
            <div class="card text-center py-4">
                <p class="text-2xl font-bold text-indigo-500">{{ totals.sakit }}</p>
                <p class="text-xs text-gray-500">Sakit</p>
            </div>
            <div class="card text-center py-4">
                <p class="text-2xl font-bold text-red-600">{{ totals.alpa }}</p>
                <p class="text-xs text-gray-500">Alpa</p>
            </div>
        </div>

        <!-- Table -->
        <div class="card overflow-hidden p-0">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">NIS</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Nama Siswa</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Kelas</th>
                        <th class="px-4 py-3 text-center text-xs font-medium uppercase text-gray-500">Hadir</th>
                        <th class="px-4 py-3 text-center text-xs font-medium uppercase text-gray-500">Terlambat</th>
                        <th class="px-4 py-3 text-center text-xs font-medium uppercase text-gray-500">Izin</th>
                        <th class="px-4 py-3 text-center text-xs font-medium uppercase text-gray-500">Sakit</th>
                        <th class="px-4 py-3 text-center text-xs font-medium uppercase text-gray-500">Alpa</th>
                        <th class="px-4 py-3 text-center text-xs font-medium uppercase text-gray-500">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    <tr v-for="row in rows" :key="row.student_id">
                        <td class="px-6 py-3 font-mono text-gray-600">{{ row.nis }}</td>
                        <td class="px-6 py-3 font-medium text-gray-900">{{ row.name }}</td>
                        <td class="px-6 py-3 text-gray-600">{{ row.class_name }}</td>
                        <td class="px-4 py-3 text-center text-green-700 font-medium">{{ row.hadir }}</td>
                        <td class="px-4 py-3 text-center text-yellow-700 font-medium">{{ row.terlambat }}</td>
                        <td class="px-4 py-3 text-center text-blue-700 font-medium">{{ row.izin }}</td>
                        <td class="px-4 py-3 text-center text-indigo-700 font-medium">{{ row.sakit }}</td>
                        <td class="px-4 py-3 text-center text-red-700 font-medium">{{ row.alpa }}</td>
                        <td class="px-4 py-3 text-center font-bold text-gray-900">{{ row.total }}</td>
                    </tr>
                    <tr v-if="rows.length === 0">
                        <td colspan="9" class="px-6 py-8 text-center text-gray-500">Tidak ada data siswa.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
