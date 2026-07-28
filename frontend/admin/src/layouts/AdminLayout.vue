<script setup lang="ts">
import AppHeader from '@/components/layout/AppHeader.vue';
import SidebarMenu from '@/components/layout/SidebarMenu.vue';
import { useAppStore } from '@/stores/app';

const appStore = useAppStore();
</script>

<template>
  <div class="admin-shell">
    <aside
      class="admin-sidebar"
      :class="{ collapsed: appStore.sidebarCollapsed }"
    >
      <SidebarMenu />
    </aside>

    <div class="admin-content">
      <AppHeader />

      <main class="admin-main">
        <router-view />
      </main>
    </div>
  </div>
</template>

