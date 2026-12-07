<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import type { PageProps } from '@/types'

const page = usePage<PageProps>()
const user = computed(() => page.props.auth.user)

const isSidebarOpen = ref(true)

const navigation = computed(() => {
    const role = user.value?.role
    const items = [
        {
            name: 'Dashboard',
            href: route('dashboard'),
            icon: '🏠',
            roles: ['admin', 'wali_kelas', 'petugas_scan'],
        },
        {
            name: 'Scan QR',
            href: route('scan.index'),
            icon: '📷',
            roles: ['admin', 'petugas_scan'],
        },
        {
            name: 'Siswa',
            href: route('students.index'),
            icon: '👨‍🎓',
            roles: ['admin', 'wali_kelas'],
        },
        {
            name: 'Kelas',
            href: route('classes.index'),
            icon: '🏫',
            roles: ['admin'],
        },
        {
            name: 'Absensi',
            href: route('attendances.index'),
            icon: '✅',
            roles: ['admin', 'wali_kelas'],
        },
        {
            name: 'Laporan',
            href: route('reports.index'),
            icon: '📊',
            roles: ['admin', 'wali_kelas'],
        },
        {
            name: 'Anomali',
            href: route('flags.index'),
            icon: '🚩',
            roles: ['admin', 'wali_kelas'],
        },
        {
            name: 'Perangkat',
            href: route('scan-devices.index'),
            icon: '📱',
            roles: ['admin'],
        },
        {
            name: 'Audit Log',
            href: route('audit-logs.index'),
            icon: '📜',
            roles: ['admin'],
        },
        {
            name: 'Pengaturan',
            href: route('settings.index'),
            icon: '⚙️',
            roles: ['admin'],
        },
    ]
    return items.filter((item) => item.roles.includes(role))
})

const roleBadge: Record<string, string> = {
    admin: 'Admin',
    wali_kelas: 'Wali Kelas',
    petugas_scan: 'Petugas Scan',
}

const isActiveRoute = (href: string) => {
    const currentPath = page.url.split('?')[0]
    try {
        const targetPath = new URL(href, window.location.origin).pathname
        return targetPath === '/' ? currentPath === '/' : currentPath.startsWith(targetPath)
    } catch {
        return false
    }
}
</script>

<template>
    <div class="flex h-screen overflow-hidden bg-gray-100">
        <!-- Sidebar -->
        <aside
            :class="[
                'flex flex-col bg-white border-r border-gray-200 transition-all duration-200',
                isSidebarOpen ? 'w-64' : 'w-16',
            ]"
        >
            <!-- Logo -->
            <div class="flex h-16 items-center gap-3 border-b border-gray-200 px-4">
                <span class="text-2xl">📋</span>
                <span v-if="isSidebarOpen" class="text-lg font-bold text-primary-700">AbsensiQR</span>
            </div>

            <!-- Nav -->
            <nav class="flex-1 overflow-y-auto py-4">
                <ul class="space-y-1 px-2">
                    <li v-for="item in navigation" :key="item.name">
                        <Link
                            :href="item.href"
                            class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 hover:text-gray-900 transition-colors"
                            :class="{ 'bg-primary-50 text-primary-700': isActiveRoute(item.href) }"
                        >
                            <span class="text-lg">{{ item.icon }}</span>
                            <span v-if="isSidebarOpen">{{ item.name }}</span>
                        </Link>
                    </li>
                </ul>
            </nav>

            <!-- User info -->
            <div class="border-t border-gray-200 p-4">
                <div v-if="isSidebarOpen" class="mb-2">
                    <p class="text-sm font-medium text-gray-900 truncate">{{ user?.name }}</p>
                    <span class="badge-blue text-xs">{{ roleBadge[user?.role] }}</span>
                </div>
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors"
                >
                    <span>🚪</span>
                    <span v-if="isSidebarOpen">Keluar</span>
                </Link>
            </div>
        </aside>

        <!-- Main content -->
        <div class="flex flex-1 flex-col overflow-hidden">
            <!-- Top bar -->
            <header class="flex h-16 items-center justify-between border-b border-gray-200 bg-white px-6">
                <button
                    class="rounded-md p-1.5 text-gray-500 hover:bg-gray-100"
                    @click="isSidebarOpen = !isSidebarOpen"
                >
                    ☰
                </button>

                <!-- Flash messages -->
                <div v-if="page.props.flash?.success" class="flex items-center gap-2 rounded-md bg-green-50 px-4 py-2 text-sm text-green-700">
                    ✅ {{ page.props.flash.success }}
                </div>
                <div v-if="page.props.flash?.error" class="flex items-center gap-2 rounded-md bg-red-50 px-4 py-2 text-sm text-red-700">
                    ❌ {{ page.props.flash.error }}
                </div>

                <div class="text-sm text-gray-500">
                    {{ new Date().toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) }}
                </div>
            </header>

            <!-- Page content -->
            <main class="flex-1 overflow-y-auto p-6">
                <slot />
            </main>
        </div>
    </div>
</template>
