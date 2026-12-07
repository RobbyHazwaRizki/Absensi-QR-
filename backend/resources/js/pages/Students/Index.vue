<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import type { Class as SchoolClass, PageProps, Paginated, Student } from '@/types'

defineOptions({ layout: AppLayout })

interface StudentRow extends Student {
    school_class?: SchoolClass
}

const props = defineProps<{
    students: Paginated<StudentRow>
    classes: SchoolClass[]
    filters: {
        search: string
        class_id: number | null
        status: string | null
    }
}>()

const page = usePage<PageProps>()
const isAdmin = computed(() => page.props.auth.user?.role === 'admin')

const search = ref(props.filters.search ?? '')
const classId = ref<string | number>(props.filters.class_id ?? '')
const status = ref(props.filters.status ?? '')

const applyFilters = () => {
    router.get(
        route('students.index'),
        {
            search: search.value || undefined,
            class_id: classId.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true }
    )
}

const deleteStudent = (student: StudentRow) => {
    if (!confirm(`Hapus siswa ${student.name} (${student.nis})?`)) return
    router.delete(route('students.destroy', { student: student.id }))
}

const showImportModal = ref(false)
const importForm = useForm({
    file: null as File | null,
})

const handleFileChange = (e: Event) => {
    const target = e.target as HTMLInputElement
    importForm.file = target.files?.[0] ?? null
}

const submitImport = () => {
    importForm.post(route('students.import'), {
        forceFormData: true,
        onSuccess: () => {
            showImportModal.value = false
            importForm.reset()
        },
    })
}

const cardsPdfUrl = computed(() => {
    const params: Record<string, string | number> = {}
    if (classId.value) params.kelas = classId.value
    return route('students.cards-pdf', params)
})
</script>

<template>
    <div>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Data Siswa</h1>
                <p class="text-sm text-gray-500">Kelola data siswa, foto profil, QR token, dan cetak kartu.</p>
            </div>
            <div v-if="isAdmin" class="flex flex-wrap gap-2">
                <a :href="cardsPdfUrl" target="_blank" class="btn-secondary">
                    🪪 Cetak Kartu PDF
                </a>
                <button class="btn-secondary" @click="showImportModal = true">
                    📥 Impor CSV
                </button>
                <Link :href="route('students.create')" class="btn-primary">
                    + Tambah Siswa
                </Link>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-6">
            <form class="grid grid-cols-1 gap-4 sm:grid-cols-4" @submit.prevent="applyFilters">
                <input
                    v-model="search"
                    type="text"
                    class="form-input"
                    placeholder="Cari NIS atau nama siswa..."
                />
                <select v-model="classId" class="form-input" @change="applyFilters">
                    <option value="">Semua Kelas</option>
                    <option v-for="cls in classes" :key="cls.id" :value="cls.id">{{ cls.name }}</option>
                </select>
                <select v-model="status" class="form-input" @change="applyFilters">
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
                <button type="submit" class="btn-primary">Filter</button>
            </form>
        </div>

        <!-- Table -->
        <div class="card overflow-hidden p-0">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Siswa</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">NIS</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Kelas</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Email Orang Tua</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    <tr v-for="student in students.data" :key="student.id">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <img
                                    v-if="student.photo_url"
                                    :src="student.photo_url"
                                    :alt="student.name"
                                    class="h-10 w-10 rounded-full object-cover border border-gray-200"
                                />
                                <div v-else class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-200 text-xs font-bold text-gray-500">
                                    {{ student.name.slice(0, 2).toUpperCase() }}
                                </div>
                                <Link :href="route('students.show', { student: student.id })" class="font-medium text-gray-900 hover:text-primary-600">
                                    {{ student.name }}
                                </Link>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm font-mono text-gray-600">{{ student.nis }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ student.school_class?.name ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ student.parent_email ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm">
                            <span :class="student.is_active ? 'badge-green' : 'badge-gray'">
                                {{ student.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right text-sm space-x-2">
                            <Link :href="route('students.show', { student: student.id })" class="text-primary-600 hover:underline">
                                Detail / QR
                            </Link>
                            <template v-if="isAdmin">
                                <Link :href="route('students.edit', { student: student.id })" class="text-gray-600 hover:underline">
                                    Edit
                                </Link>
                                <button class="text-red-600 hover:underline" @click="deleteStudent(student)">
                                    Hapus
                                </button>
                            </template>
                        </td>
                    </tr>
                    <tr v-if="students.data.length === 0">
                        <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-500">Tidak ada data siswa ditemukan.</td>
                    </tr>
                </tbody>
            </table>

            <!-- Pagination -->
            <div v-if="students.links.length > 3" class="flex items-center justify-between border-t border-gray-200 bg-gray-50 px-6 py-3">
                <p class="text-xs text-gray-500">Total {{ students.total }} siswa</p>
                <div class="flex gap-1">
                    <template v-for="(link, idx) in students.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="rounded px-3 py-1 text-xs"
                            :class="link.active ? 'bg-primary-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-100'"
                        >
                            <span v-html="link.label" />
                        </Link>
                    </template>
                </div>
            </div>
        </div>

        <!-- Import CSV Modal -->
        <div v-if="showImportModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="mb-2 text-lg font-semibold">Impor Siswa dari CSV</h3>
                <p class="mb-4 text-xs text-gray-500">
                    Format header CSV: <code class="font-mono bg-gray-100 px-1 rounded">nis,name,class_name,parent_email</code>
                </p>
                <form class="space-y-4" @submit.prevent="submitImport">
                    <div>
                        <input type="file" accept=".csv,text/csv" class="form-input" required @change="handleFileChange" />
                        <p v-if="importForm.errors.file" class="mt-1 text-xs text-red-600">{{ importForm.errors.file }}</p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="btn-secondary" @click="showImportModal = false">Batal</button>
                        <button type="submit" class="btn-primary" :disabled="importForm.processing">Impor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
