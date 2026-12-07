<script setup lang="ts">
import { useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import type { Class as SchoolClass } from '@/types'

defineOptions({ layout: AppLayout })

interface AttendanceRuleItem {
    id: number
    name: string
    class_id: number | null
    school_class?: SchoolClass | null
    start_time: string
    late_after: string
    is_active: boolean
}

interface HolidayItem {
    id: number
    date: string
    description: string
}

const props = defineProps<{
    rules: AttendanceRuleItem[]
    holidays: HolidayItem[]
    classes: SchoolClass[]
}>()

const defaultRule = props.rules.find((r) => r.class_id === null)

const ruleForm = useForm({
    action: 'save_rule',
    id: defaultRule?.id ?? null as number | null,
    name: defaultRule?.name ?? 'Aturan Jam Masuk Sekolah',
    class_id: '' as string | number,
    start_time: defaultRule?.start_time?.slice(0, 5) ?? '07:00',
    late_after: defaultRule?.late_after?.slice(0, 5) ?? '07:30',
    is_active: defaultRule?.is_active ?? true,
})

const editRule = (rule: AttendanceRuleItem) => {
    ruleForm.id = rule.id
    ruleForm.name = rule.name
    ruleForm.class_id = rule.class_id ?? ''
    ruleForm.start_time = rule.start_time.slice(0, 5)
    ruleForm.late_after = rule.late_after.slice(0, 5)
    ruleForm.is_active = rule.is_active
}

const resetRuleForm = () => {
    ruleForm.id = null
    ruleForm.name = ''
    ruleForm.class_id = ''
    ruleForm.start_time = '07:00'
    ruleForm.late_after = '07:30'
    ruleForm.is_active = true
}

const submitRule = () => {
    ruleForm
        .transform((data) => ({
            ...data,
            class_id: data.class_id === '' ? null : Number(data.class_id),
        }))
        .put(route('settings.update'))
}

const holidayForm = useForm({
    action: 'store_holiday',
    date: '',
    description: '',
})

const submitHoliday = () => {
    holidayForm.put(route('settings.update'), {
        onSuccess: () => holidayForm.reset('date', 'description'),
    })
}

const deleteHoliday = (holiday: HolidayItem) => {
    if (!confirm(`Hapus hari libur ${holiday.description}?`)) return
    router.put(route('settings.update'), {
        action: 'delete_holiday',
        holiday_id: holiday.id,
    })
}
</script>

<template>
    <div class="space-y-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Pengaturan Waktu &amp; Hari Libur</h1>
            <p class="text-sm text-gray-500">Atur jam masuk, batas terlambat, dan daftar hari libur sekolah.</p>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Attendance Rule Form -->
            <div class="card space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">{{ ruleForm.id ? 'Edit Aturan Waktu' : 'Tambah Aturan Waktu' }}</h2>
                    <button v-if="ruleForm.id" type="button" class="text-xs text-primary-600 hover:underline" @click="resetRuleForm">
                        + Buat Baru
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="submitRule">
                    <div>
                        <label class="form-label">Nama Aturan</label>
                        <input v-model="ruleForm.name" type="text" class="form-input mt-1" required />
                        <p v-if="ruleForm.errors.name" class="mt-1 text-xs text-red-600">{{ ruleForm.errors.name }}</p>
                    </div>

                    <div>
                        <label class="form-label">Berlaku Untuk Kelas</label>
                        <select v-model="ruleForm.class_id" class="form-input mt-1">
                            <option value="">Semua Kelas (Default Sekolah)</option>
                            <option v-for="cls in classes" :key="cls.id" :value="cls.id">{{ cls.name }}</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Jam Masuk</label>
                            <input v-model="ruleForm.start_time" type="time" class="form-input mt-1" required />
                            <p v-if="ruleForm.errors.start_time" class="mt-1 text-xs text-red-600">{{ ruleForm.errors.start_time }}</p>
                        </div>
                        <div>
                            <label class="form-label">Batas Terlambat</label>
                            <input v-model="ruleForm.late_after" type="time" class="form-input mt-1" required />
                            <p v-if="ruleForm.errors.late_after" class="mt-1 text-xs text-red-600">{{ ruleForm.errors.late_after }}</p>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input v-model="ruleForm.is_active" type="checkbox" class="rounded border-gray-300 text-primary-600" />
                        Aktif
                    </label>

                    <button type="submit" class="btn-primary" :disabled="ruleForm.processing">
                        Simpan Aturan
                    </button>
                </form>

                <!-- Existing Rules -->
                <div class="border-t border-gray-200 pt-4">
                    <h3 class="mb-2 text-sm font-semibold text-gray-700">Daftar Aturan</h3>
                    <ul class="space-y-2 text-sm">
                        <li
                            v-for="r in rules"
                            :key="r.id"
                            class="flex items-center justify-between rounded-lg border border-gray-200 px-3 py-2"
                        >
                            <div>
                                <p class="font-medium text-gray-900">{{ r.name }}</p>
                                <p class="text-xs text-gray-500">
                                    {{ r.school_class?.name ?? 'Default Sekolah' }} · Masuk {{ r.start_time.slice(0, 5) }} · Terlambat &gt; {{ r.late_after.slice(0, 5) }}
                                </p>
                            </div>
                            <button type="button" class="text-xs text-primary-600 hover:underline" @click="editRule(r)">Edit</button>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Holidays Management -->
            <div class="card space-y-4">
                <h2 class="text-lg font-semibold">Hari Libur</h2>
                <p class="text-xs text-gray-500">Siswa tidak akan ditandai Alpa otomatis pada hari libur dan akhir pekan.</p>

                <form class="space-y-3" @submit.prevent="submitHoliday">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="form-label">Tanggal</label>
                            <input v-model="holidayForm.date" type="date" class="form-input mt-1" required />
                            <p v-if="holidayForm.errors.date" class="mt-1 text-xs text-red-600">{{ holidayForm.errors.date }}</p>
                        </div>
                        <div>
                            <label class="form-label">Keterangan</label>
                            <input v-model="holidayForm.description" type="text" class="form-input mt-1" placeholder="contoh: Hari Kemerdekaan" required />
                            <p v-if="holidayForm.errors.description" class="mt-1 text-xs text-red-600">{{ holidayForm.errors.description }}</p>
                        </div>
                    </div>
                    <button type="submit" class="btn-secondary" :disabled="holidayForm.processing">
                        + Tambah Hari Libur
                    </button>
                </form>

                <div class="border-t border-gray-200 pt-4">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-medium uppercase text-gray-500">Tanggal</th>
                                <th class="px-3 py-2 text-left text-xs font-medium uppercase text-gray-500">Keterangan</th>
                                <th class="px-3 py-2 text-right text-xs font-medium uppercase text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <tr v-for="h in holidays" :key="h.id">
                                <td class="px-3 py-2 font-mono">{{ h.date.slice(0, 10) }}</td>
                                <td class="px-3 py-2">{{ h.description }}</td>
                                <td class="px-3 py-2 text-right">
                                    <button type="button" class="text-xs text-red-600 hover:underline" @click="deleteHoliday(h)">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="holidays.length === 0">
                                <td colspan="3" class="px-3 py-4 text-center text-gray-500">Belum ada hari libur terdaftar.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>
