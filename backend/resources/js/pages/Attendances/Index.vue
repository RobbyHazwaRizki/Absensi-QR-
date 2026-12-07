<script setup lang="ts">
import { ref } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import type { Attendance, AttendanceStatus, Class as SchoolClass, Paginated, Student } from '@/types'

defineOptions({ layout: AppLayout })

interface AttendanceRow extends Attendance {
    student?: Student & { school_class?: SchoolClass }
}

const props = defineProps<{
    attendances: Paginated<AttendanceRow>
    classes: SchoolClass[]
    students: Array<{ id: number; nis: string; name: string; class_id: number }>
    filters: {
        date: string
        class_id: number | null
        status: string | null
    }
}>()

const date = ref(props.filters.date)
const classId = ref<string | number>(props.filters.class_id ?? '')
const status = ref(props.filters.status ?? '')

const applyFilters = () => {
    router.get(
        route('attendances.index'),
        {
            date: date.value || undefined,
            class_id: classId.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true }
    )
}

// Manual Izin/Sakit modal
const showManualModal = ref(false)
const manualForm = useForm({
    student_id: '' as string | number,
    date: props.filters.date,
    status: 'izin' as AttendanceStatus,
    notes: '',
})

const submitManual = () => {
    manualForm.post(route('attendances.manual'), {
        onSuccess: () => {
            showManualModal.value = false
            manualForm.reset('student_id', 'notes')
        },
    })
}

// Edit/Correct modal
const editingAttendance = ref<AttendanceRow | null>(null)
const editForm = useForm({
    status: 'hadir' as AttendanceStatus,
    notes: '',
})

const openEdit = (att: AttendanceRow) => {
    editingAttendance.value = att
    editForm.status = att.status
    editForm.notes = att.notes ?? ''
}

const submitEdit = () => {
    if (!editingAttendance.value) return
    editForm.put(route('attendances.update', { attendance: editingAttendance.value.id }), {
        onSuccess: () => {
            editingAttendance.value = null
        },
    })
}

const statusBadgeClass = (s: string) => {
    switch (s) {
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
    <div>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Daftar &amp; Koreksi Absensi</h1>
                <p class="text-sm text-gray-500">Lihat kehadiran harian, input izin/sakit, atau koreksi status (tercatat di audit log).</p>
            </div>
            <button class="btn-primary" @click="showManualModal = true">+ Input Izin / Sakit</button>
        </div>

        <!-- Filters -->
        <div class="card mb-6">
            <form class="grid grid-cols-1 gap-4 sm:grid-cols-4" @submit.prevent="applyFilters">
                <input v-model="date" type="date" class="form-input" @change="applyFilters" />
                <select v-model="classId" class="form-input" @change="applyFilters">
                    <option value="">Semua Kelas</option>
                    <option v-for="cls in classes" :key="cls.id" :value="cls.id">{{ cls.name }}</option>
                </select>
                <select v-model="status" class="form-input" @change="applyFilters">
                    <option value="">Semua Status</option>
                    <option value="hadir">Hadir</option>
                    <option value="terlambat">Terlambat</option>
                    <option value="izin">Izin</option>
                    <option value="sakit">Sakit</option>
                    <option value="alpa">Alpa</option>
                </select>
                <button type="submit" class="btn-primary">Tampilkan</button>
            </form>
        </div>

        <!-- Table -->
        <div class="card overflow-hidden p-0">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Siswa</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Kelas</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Jam Scan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Keterangan</th>
                        <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    <tr v-for="att in attendances.data" :key="att.id">
                        <td class="px-6 py-4">
                            <p class="font-medium text-gray-900">{{ att.student?.name ?? '-' }}</p>
                            <p class="text-xs font-mono text-gray-500">{{ att.student?.nis ?? '-' }}</p>
                        </td>
                        <td class="px-6 py-4 text-gray-600">{{ att.student?.school_class?.name ?? '-' }}</td>
                        <td class="px-6 py-4 font-mono text-gray-600">{{ att.scan_time ?? '-' }}</td>
                        <td class="px-6 py-4">
                            <span :class="statusBadgeClass(att.status)">{{ att.status }}</span>
                        </td>
                        <td class="px-6 py-4 text-gray-500">{{ att.notes ?? '-' }}</td>
                        <td class="px-6 py-4 text-right">
                            <button class="text-primary-600 hover:underline" @click="openEdit(att)">Koreksi</button>
                        </td>
                    </tr>
                    <tr v-if="attendances.data.length === 0">
                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">Belum ada data absensi pada tanggal ini.</td>
                    </tr>
                </tbody>
            </table>

            <div v-if="attendances.links.length > 3" class="flex items-center justify-between border-t border-gray-200 bg-gray-50 px-6 py-3">
                <p class="text-xs text-gray-500">Total {{ attendances.total }} catatan</p>
                <div class="flex gap-1">
                    <template v-for="(link, idx) in attendances.links" :key="idx">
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

        <!-- Manual Izin/Sakit Modal -->
        <div v-if="showManualModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="mb-4 text-lg font-semibold">Input Izin / Sakit / Manual</h3>
                <form class="space-y-4" @submit.prevent="submitManual">
                    <div>
                        <label class="form-label">Siswa</label>
                        <select v-model="manualForm.student_id" class="form-input mt-1" required>
                            <option value="">-- Pilih Siswa --</option>
                            <option v-for="s in students" :key="s.id" :value="s.id">{{ s.nis }} — {{ s.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Tanggal</label>
                        <input v-model="manualForm.date" type="date" class="form-input mt-1" required />
                    </div>
                    <div>
                        <label class="form-label">Status</label>
                        <select v-model="manualForm.status" class="form-input mt-1" required>
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                            <option value="hadir">Hadir</option>
                            <option value="terlambat">Terlambat</option>
                            <option value="alpa">Alpa</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Keterangan</label>
                        <textarea v-model="manualForm.notes" rows="2" class="form-input mt-1" placeholder="contoh: Demam, surat dokter menyusul" />
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="btn-secondary" @click="showManualModal = false">Batal</button>
                        <button type="submit" class="btn-primary" :disabled="manualForm.processing">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit/Correct Modal -->
        <div v-if="editingAttendance" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="mb-2 text-lg font-semibold">Koreksi Absensi</h3>
                <p class="mb-4 text-sm text-gray-500">{{ editingAttendance.student?.name }} ({{ editingAttendance.date }})</p>
                <form class="space-y-4" @submit.prevent="submitEdit">
                    <div>
                        <label class="form-label">Status Baru</label>
                        <select v-model="editForm.status" class="form-input mt-1" required>
                            <option value="hadir">Hadir</option>
                            <option value="terlambat">Terlambat</option>
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                            <option value="alpa">Alpa</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Alasan / Keterangan</label>
                        <textarea v-model="editForm.notes" rows="2" class="form-input mt-1" placeholder="Catatan koreksi..." />
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="btn-secondary" @click="editingAttendance = null">Batal</button>
                        <button type="submit" class="btn-primary" :disabled="editForm.processing">Simpan Koreksi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
