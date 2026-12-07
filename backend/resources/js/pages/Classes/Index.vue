<script setup lang="ts">
import { ref } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import type { AcademicYear, Class as SchoolClass, User } from '@/types'

defineOptions({ layout: AppLayout })

interface ClassItem extends SchoolClass {
    academic_year?: AcademicYear
}

const props = defineProps<{
    classes: ClassItem[]
    academicYears: AcademicYear[]
    teachers: User[]
}>()

const showClassModal = ref(false)
const editingClass = ref<ClassItem | null>(null)

const classForm = useForm({
    name: '',
    academic_year_id: props.academicYears.find((y) => y.is_active)?.id ?? props.academicYears[0]?.id ?? '',
    homeroom_teacher_id: '' as string | number,
})

const openCreateClass = () => {
    editingClass.value = null
    classForm.reset()
    classForm.academic_year_id = props.academicYears.find((y) => y.is_active)?.id ?? props.academicYears[0]?.id ?? ''
    classForm.homeroom_teacher_id = ''
    showClassModal.value = true
}

const openEditClass = (cls: ClassItem) => {
    editingClass.value = cls
    classForm.name = cls.name
    classForm.academic_year_id = cls.academic_year_id
    classForm.homeroom_teacher_id = cls.homeroom_teacher_id ?? ''
    showClassModal.value = true
}

const submitClass = () => {
    const payload = {
        ...classForm.data(),
        homeroom_teacher_id: classForm.homeroom_teacher_id === '' ? null : Number(classForm.homeroom_teacher_id),
    }

    if (editingClass.value) {
        classForm.transform(() => payload).put(route('classes.update', { class: editingClass.value!.id }), {
            onSuccess: () => {
                showClassModal.value = false
            },
        })
    } else {
        classForm.transform(() => payload).post(route('classes.store'), {
            onSuccess: () => {
                showClassModal.value = false
            },
        })
    }
}

const deleteClass = (cls: ClassItem) => {
    if (!confirm(`Hapus kelas ${cls.name}?`)) return
    router.delete(route('classes.destroy', { class: cls.id }))
}

// Academic Year modal
const showYearModal = ref(false)
const editingYear = ref<AcademicYear | null>(null)

const yearForm = useForm({
    name: '',
    start_date: '',
    end_date: '',
    is_active: false,
})

const openCreateYear = () => {
    editingYear.value = null
    yearForm.reset()
    yearForm.is_active = false
    showYearModal.value = true
}

const openEditYear = (year: AcademicYear) => {
    editingYear.value = year
    yearForm.name = year.name
    yearForm.start_date = year.start_date.slice(0, 10)
    yearForm.end_date = year.end_date.slice(0, 10)
    yearForm.is_active = year.is_active
    showYearModal.value = true
}

const submitYear = () => {
    if (editingYear.value) {
        yearForm.put(route('academic-years.update', { academic_year: editingYear.value.id }), {
            onSuccess: () => {
                showYearModal.value = false
            },
        })
    } else {
        yearForm.post(route('academic-years.store'), {
            onSuccess: () => {
                showYearModal.value = false
            },
        })
    }
}

const deleteYear = (year: AcademicYear) => {
    if (!confirm(`Hapus tahun ajaran ${year.name}?`)) return
    router.delete(route('academic-years.destroy', { academic_year: year.id }))
}
</script>

<template>
    <div class="space-y-8">
        <!-- Classes Section -->
        <div>
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Kelas &amp; Tahun Ajaran</h1>
                    <p class="text-sm text-gray-500">Kelola data kelas, wali kelas, dan tahun ajaran aktif.</p>
                </div>
                <div class="flex gap-2">
                    <button class="btn-secondary" @click="openCreateYear">+ Tahun Ajaran</button>
                    <button class="btn-primary" @click="openCreateClass">+ Tambah Kelas</button>
                </div>
            </div>

            <div class="card overflow-hidden p-0">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Nama Kelas</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tahun Ajaran</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Wali Kelas</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Jumlah Siswa</th>
                            <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr v-for="cls in classes" :key="cls.id">
                            <td class="px-6 py-4 text-sm font-semibold text-gray-900">{{ cls.name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ cls.academic_year?.name ?? '-' }}
                                <span v-if="cls.academic_year?.is_active" class="badge-green ml-1">Aktif</span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ cls.homeroom_teacher?.name ?? '-' }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ cls.students_count ?? 0 }} siswa</td>
                            <td class="px-6 py-4 text-right text-sm space-x-2">
                                <button class="text-primary-600 hover:underline" @click="openEditClass(cls)">Edit</button>
                                <button class="text-red-600 hover:underline" @click="deleteClass(cls)">Hapus</button>
                            </td>
                        </tr>
                        <tr v-if="classes.length === 0">
                            <td colspan="5" class="px-6 py-8 text-center text-sm text-gray-500">Belum ada data kelas.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Academic Years Section -->
        <div>
            <h2 class="mb-4 text-lg font-semibold text-gray-900">Daftar Tahun Ajaran</h2>
            <div class="card overflow-hidden p-0">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tahun Ajaran</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Periode</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr v-for="year in academicYears" :key="year.id">
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ year.name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ year.start_date.slice(0, 10) }} s/d {{ year.end_date.slice(0, 10) }}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span :class="year.is_active ? 'badge-green' : 'badge-gray'">
                                    {{ year.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right text-sm space-x-2">
                                <button class="text-primary-600 hover:underline" @click="openEditYear(year)">Edit</button>
                                <button class="text-red-600 hover:underline" @click="deleteYear(year)">Hapus</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Class Modal -->
        <div v-if="showClassModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="mb-4 text-lg font-semibold">{{ editingClass ? 'Edit Kelas' : 'Tambah Kelas' }}</h3>
                <form class="space-y-4" @submit.prevent="submitClass">
                    <div>
                        <label class="form-label">Nama Kelas</label>
                        <input v-model="classForm.name" type="text" class="form-input mt-1" placeholder="contoh: X-A" required />
                        <p v-if="classForm.errors.name" class="mt-1 text-xs text-red-600">{{ classForm.errors.name }}</p>
                    </div>
                    <div>
                        <label class="form-label">Tahun Ajaran</label>
                        <select v-model="classForm.academic_year_id" class="form-input mt-1" required>
                            <option v-for="y in academicYears" :key="y.id" :value="y.id">
                                {{ y.name }} {{ y.is_active ? '(Aktif)' : '' }}
                            </option>
                        </select>
                        <p v-if="classForm.errors.academic_year_id" class="mt-1 text-xs text-red-600">{{ classForm.errors.academic_year_id }}</p>
                    </div>
                    <div>
                        <label class="form-label">Wali Kelas</label>
                        <select v-model="classForm.homeroom_teacher_id" class="form-input mt-1">
                            <option value="">-- Belum ditentukan --</option>
                            <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
                        </select>
                        <p v-if="classForm.errors.homeroom_teacher_id" class="mt-1 text-xs text-red-600">{{ classForm.errors.homeroom_teacher_id }}</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="btn-secondary" @click="showClassModal = false">Batal</button>
                        <button type="submit" class="btn-primary" :disabled="classForm.processing">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Academic Year Modal -->
        <div v-if="showYearModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="mb-4 text-lg font-semibold">{{ editingYear ? 'Edit Tahun Ajaran' : 'Tambah Tahun Ajaran' }}</h3>
                <form class="space-y-4" @submit.prevent="submitYear">
                    <div>
                        <label class="form-label">Nama Tahun Ajaran</label>
                        <input v-model="yearForm.name" type="text" class="form-input mt-1" placeholder="contoh: 2026/2027" required />
                        <p v-if="yearForm.errors.name" class="mt-1 text-xs text-red-600">{{ yearForm.errors.name }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="form-label">Tanggal Mulai</label>
                            <input v-model="yearForm.start_date" type="date" class="form-input mt-1" required />
                            <p v-if="yearForm.errors.start_date" class="mt-1 text-xs text-red-600">{{ yearForm.errors.start_date }}</p>
                        </div>
                        <div>
                            <label class="form-label">Tanggal Selesai</label>
                            <input v-model="yearForm.end_date" type="date" class="form-input mt-1" required />
                            <p v-if="yearForm.errors.end_date" class="mt-1 text-xs text-red-600">{{ yearForm.errors.end_date }}</p>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input v-model="yearForm.is_active" type="checkbox" class="rounded border-gray-300 text-primary-600" />
                        Jadikan tahun ajaran aktif
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="btn-secondary" @click="showYearModal = false">Batal</button>
                        <button type="submit" class="btn-primary" :disabled="yearForm.processing">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
