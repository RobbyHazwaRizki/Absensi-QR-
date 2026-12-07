<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import AuthLayout from '@/layouts/AuthLayout.vue'

defineOptions({ layout: AuthLayout })

const form = useForm({
    email: '',
    password: '',
    remember: false,
})

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    })
}
</script>

<template>
    <div>
        <h2 class="mb-6 text-xl font-semibold text-gray-900">Masuk ke Sistem</h2>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <label class="form-label" for="email">Email</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="form-input mt-1"
                    placeholder="email@sekolah.id"
                    autocomplete="email"
                    required
                    autofocus
                />
                <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
            </div>

            <div>
                <label class="form-label" for="password">Password</label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    class="form-input mt-1"
                    placeholder="••••••••"
                    autocomplete="current-password"
                    required
                />
                <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">{{ form.errors.password }}</p>
            </div>

            <div class="flex items-center">
                <input
                    id="remember"
                    v-model="form.remember"
                    type="checkbox"
                    class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                />
                <label for="remember" class="ml-2 text-sm text-gray-600">Ingat saya</label>
            </div>

            <button
                type="submit"
                class="btn-primary w-full"
                :disabled="form.processing"
            >
                <span v-if="form.processing">Memuat…</span>
                <span v-else>Masuk</span>
            </button>
        </form>

        <!-- Demo accounts hint -->
        <div class="mt-6 rounded-md bg-gray-50 p-4 text-xs text-gray-500">
            <p class="font-medium text-gray-600 mb-1">Akun Demo:</p>
            <p>admin@demo.test / petugas@demo.test / walikelas@demo.test</p>
            <p>Password: <code class="font-mono">password</code></p>
        </div>
    </div>
</template>
