<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import type { Class as SchoolClass } from '@/types'

defineOptions({ layout: AppLayout })

defineProps<{
    classes: SchoolClass[]
}>()

const form = useForm({
    nis: '',
    name: '',
    class_id: '' as string | number,
    parent_email: '',
    photo: null as File | null,
    is_active: true,
})

const handlePhoto = (e: Event) => {
    const target = e.target as HTMLInputElement
    form.photo = target.files?.[0] ?? null
}

const submit = () => {
    form.post(route('students.store'), {
        forceFormData: true,
    })
}
</script>

<template>
    <div class="max-w-2xl">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Tambah Siswa</h1>
                <p class="text-sm text-gray-500">Token QR unik akan dibuat otomatis.</p>
            </div>
            <Link :href="route('students.index')" class="btn-secondary">Kembali</Link>
        </div>

        <form class="card space-y-4" @submit.prevent="submit">
            <div>
                <label class="form-label">NIS</label>
                <input v-model="form.nis" type="text" class="form-input mt-1" required />
                <p v-if="form.errors.nis" class="mt-1 text-xs text-red-600">{{ form.errors.nis }}</p>
            </div>

            <div>
                <label class="form-label">Nama Lengkap</label>
                <input v-model="form.name" type="text" class="form-input mt-1" required />
                <p v-if="form.errors.name" class="mt-1 text-xs text-red-600">{{ form.errors.name }}</p>
            </div>

            <div>
                <label class="form-label">Kelas</label>
                <select v-model="form.class_id" class="form-input mt-1" required>
                    <option value="">-- Pilih Kelas --</option>
                    <option v-for="cls in classes" :key="cls.id" :value="cls.id">{{ cls.name }}</option>
                </select>
                <p v-if="form.errors.class_id" class="mt-1 text-xs text-red-600">{{ form.errors.class_id }}</p>
            </div>

            <div>
                <label class="form-label">Email Orang Tua (opsional)</label>
                <input v-model="form.parent_email" type="email" class="form-input mt-1" placeholder="ortu@email.com" />
                <p v-if="form.errors.parent_email" class="mt-1 text-xs text-red-600">{{ form.errors.parent_email }}</p>
            </div>

            <div>
                <label class="form-label">Foto Siswa (opsional, maks 2MB)</label>
                <input type="file" accept="image/jpeg,image/png,image/webp" class="form-input mt-1" @change="handlePhoto" />
                <p v-if="form.errors.photo" class="mt-1 text-xs text-red-600">{{ form.errors.photo }}</p>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input v-model="form.is_active" type="checkbox" class="rounded border-gray-300 text-primary-600" />
                Siswa aktif
            </label>

            <div class="flex justify-end gap-2 pt-4">
                <Link :href="route('students.index')" class="btn-secondary">Batal</Link>
                <button type="submit" class="btn-primary" :disabled="form.processing">Simpan</button>
            </div>
        </form>
    </div>
</template>
