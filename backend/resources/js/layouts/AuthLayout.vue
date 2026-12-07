<script setup lang="ts">
// Auth layout – dipakai halaman login
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-primary-50 to-primary-100">
        <div class="w-full max-w-md">
            <!-- Logo -->
            <div class="mb-8 text-center">
                <span class="text-5xl">📋</span>
                <h1 class="mt-3 text-3xl font-bold text-primary-700">AbsensiQR</h1>
                <p class="mt-1 text-sm text-gray-500">Sistem Absensi Sekolah Berbasis QR</p>
            </div>

            <!-- Card -->
            <div class="card">
                <slot />
            </div>
        </div>
    </div>
</template>
