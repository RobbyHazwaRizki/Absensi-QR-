<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import type { Attendance, Class as SchoolClass, PageProps, Student } from '@/types'

defineOptions({ layout: AppLayout })

interface StudentDetail extends Student {
    school_class?: SchoolClass
    attendances?: Attendance[]
}

interface ConsentItem {
    id: number
    type: 'face' | 'webauthn'
    granted_by: string
    granted_at: string
}

const props = defineProps<{
    student: StudentDetail
    qrSvg: string
    consents?: ConsentItem[]
}>()

const page = usePage<PageProps>()
const isAdmin = computed(() => page.props.auth.user?.role === 'admin')

const regenerateQr = () => {
    if (!confirm('Regenerate token QR? Kartu lama tidak akan berlaku lagi.')) return
    router.post(route('students.regenerate-qr', { student: props.student.id }))
}

const showConsentForm = ref(false)
const consentForm = useForm({
    type: 'face' as 'face' | 'webauthn',
    granted_by: '',
    template: '',
})

const submitConsent = () => {
    consentForm.post(route('students.consents.store', { student: props.student.id }), {
        onSuccess: () => {
            showConsentForm.value = false
            consentForm.reset('granted_by', 'template')
        },
    })
}

const revokeConsent = (type: 'face' | 'webauthn') => {
    if (!confirm(`Cabut persetujuan biometrik (${type})?`)) return
    router.delete(route('students.consents.revoke', { student: props.student.id }), {
        data: { type },
    })
}
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ student.name }}</h1>
                <p class="text-sm text-gray-500">NIS: {{ student.nis }} — Kelas {{ student.school_class?.name ?? '-' }}</p>
            </div>
            <div class="flex gap-2">
                <Link :href="route('students.index')" class="btn-secondary">Kembali</Link>
                <Link v-if="isAdmin" :href="route('students.edit', { student: student.id })" class="btn-primary">Edit Siswa</Link>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <!-- Profile & Photo -->
            <div class="card flex items-start gap-6">
                <img
                    v-if="student.photo_url"
                    :src="student.photo_url"
                    :alt="student.name"
                    class="h-32 w-28 rounded-lg object-cover border border-gray-200"
                />
                <div v-else class="flex h-32 w-28 items-center justify-center rounded-lg bg-gray-100 text-xl font-bold text-gray-400">
                    {{ student.name.slice(0, 2).toUpperCase() }}
                </div>
                <div class="space-y-2 text-sm">
                    <p><span class="text-gray-500">Nama:</span> <strong>{{ student.name }}</strong></p>
                    <p><span class="text-gray-500">NIS:</span> <code class="font-mono">{{ student.nis }}</code></p>
                    <p><span class="text-gray-500">Kelas:</span> {{ student.school_class?.name ?? '-' }}</p>
                    <p><span class="text-gray-500">Email Ortu:</span> {{ student.parent_email ?? '-' }}</p>
                    <p>
                        <span class="text-gray-500">Status:</span>
                        <span :class="student.is_active ? 'badge-green ml-1' : 'badge-gray ml-1'">
                            {{ student.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </p>
                </div>
            </div>

            <!-- QR Code & Card -->
            <div class="card flex flex-col items-center text-center">
                <div class="mb-3 rounded-lg border border-gray-200 bg-white p-3" v-html="qrSvg" />
                <p class="mb-4 text-xs font-mono text-gray-500">{{ student.qr_token }}</p>
                <div v-if="isAdmin" class="flex flex-wrap justify-center gap-2">
                    <a
                        :href="route('students.cards-pdf', { student_id: student.id })"
                        target="_blank"
                        class="btn-secondary"
                    >
                        🪪 Cetak Kartu PDF
                    </a>
                    <button class="btn-danger" @click="regenerateQr">
                        🔄 Regenerate QR
                    </button>
                </div>
            </div>
        </div>

        <!-- Biometric Consent (v2) -->
        <div v-if="isAdmin" class="card">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Persetujuan Biometrik (v2 Opt-In)</h2>
                    <p class="text-xs text-gray-500">Opsional; siswa tanpa persetujuan tetap dapat absen menggunakan QR + foto.</p>
                </div>
                <button class="btn-secondary text-xs" @click="showConsentForm = !showConsentForm">
                    {{ showConsentForm ? 'Tutup' : '+ Catat Persetujuan' }}
                </button>
            </div>

            <form v-if="showConsentForm" class="mb-4 grid grid-cols-1 gap-3 rounded-lg bg-gray-50 p-4 sm:grid-cols-3" @submit.prevent="submitConsent">
                <select v-model="consentForm.type" class="form-input">
                    <option value="face">Face Scan</option>
                    <option value="webauthn">WebAuthn / Passkey</option>
                </select>
                <input v-model="consentForm.granted_by" type="text" class="form-input" placeholder="Nama orang tua/wali" required />
                <button type="submit" class="btn-primary" :disabled="consentForm.processing">Simpan Persetujuan</button>
            </form>

            <div class="space-y-2 text-sm">
                <div v-for="c in consents ?? []" :key="c.id" class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-2">
                    <div>
                        <span class="badge-green mr-2 uppercase">{{ c.type }}</span>
                        <span>Disetujui oleh <strong>{{ c.granted_by }}</strong></span>
                    </div>
                    <button class="text-xs text-red-600 hover:underline" @click="revokeConsent(c.type)">Cabut</button>
                </div>
                <p v-if="!consents?.length" class="text-xs text-gray-500">Belum ada persetujuan biometrik aktif.</p>
            </div>
        </div>

        <!-- Recent Attendances -->
        <div class="card">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">Riwayat Absensi Terbaru</h2>
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Tanggal</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Jam Scan</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Status</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Metode</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <tr v-for="att in student.attendances ?? []" :key="att.id">
                        <td class="px-4 py-2">{{ att.date }}</td>
                        <td class="px-4 py-2 font-mono">{{ att.scan_time ?? '-' }}</td>
                        <td class="px-4 py-2 capitalize">{{ att.status }}</td>
                        <td class="px-4 py-2">{{ att.verification_method }}</td>
                    </tr>
                    <tr v-if="!student.attendances?.length">
                        <td colspan="4" class="px-4 py-6 text-center text-gray-500">Belum ada catatan absensi.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
