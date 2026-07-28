<script setup lang="ts">
import { computed } from 'vue';
import { ArrowDown, Bell, Expand, Fold, Search, Setting } from '@element-plus/icons-vue';
import { useRoute, useRouter } from 'vue-router';
import { useAppStore } from '@/stores/app';
import { useAuthStore } from '@/stores/auth';

const route = useRoute();
const router = useRouter();
const appStore = useAppStore();
const authStore = useAuthStore();

const pageTitle = computed(() => String(route.meta.title || '管理后台'));
const pageDescription = computed(() => String(route.meta.description || '平台统一运营工作台'));
const userName = computed(() => authStore.user?.displayName || '访客');
const userRole = computed(() => authStore.user?.roleName || '管理员');
const userInitial = computed(() => userName.value.slice(0, 1));
const dataScopeText = computed(() => authStore.user?.dataScope.levelLabel || '数据范围待确认');

function handleLogout() {
  authStore.logout();
  router.replace({
    name: 'login',
  });
}
</script>

<template>
  <header class="app-header">
    <div class="app-header__left">
      <el-button circle text class="header-icon-button" @click="appStore.toggleSidebar()">
        <el-icon>
          <component :is="appStore.sidebarCollapsed ? Expand : Fold" />
        </el-icon>
      </el-button>

      <div class="page-meta">
        <h1>{{ pageTitle }}</h1>
        <p>{{ pageDescription }}</p>
      </div>
    </div>

    <div class="app-header__center">
      <el-input class="header-search" :prefix-icon="Search" placeholder="搜索门店、订单、用户、设备..." />
    </div>

    <div class="app-header__right">
      <span class="header-badge">{{ dataScopeText }}</span>
      <el-button circle text class="header-icon-button">
        <el-icon><Bell /></el-icon>
      </el-button>
      <el-button circle text class="header-icon-button">
        <el-icon><Setting /></el-icon>
      </el-button>

      <el-dropdown trigger="click">
        <button class="profile-trigger">
          <span class="profile-trigger__avatar">{{ userInitial }}</span>
          <span class="profile-trigger__meta">
            <span class="profile-trigger__role">{{ userRole }}</span>
            <span class="profile-trigger__name">{{ userName }}</span>
          </span>
          <el-icon><ArrowDown /></el-icon>
        </button>
        <template #dropdown>
          <el-dropdown-menu>
            <el-dropdown-item disabled>
              {{ userRole }} / {{ dataScopeText }}
            </el-dropdown-item>
            <el-dropdown-item @click="handleLogout">退出登录</el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>
    </div>
  </header>
</template>
