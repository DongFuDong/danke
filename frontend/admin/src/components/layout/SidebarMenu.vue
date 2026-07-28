<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import adminStoreApi from '@/api/stores';
import { ADMIN_MENUS } from '@/config/menu';
import { useAppStore } from '@/stores/app';
import { useAuthStore } from '@/stores/auth';

const route = useRoute();
const appStore = useAppStore();
const authStore = useAuthStore();

const activePath = computed(() => route.path);
const monitorLoading = ref(false);
const onlineStores = ref<Array<{ id: number; name: string; open_status_text?: string | null }>>([]);

const menuGroups = [
  {
    title: '主菜单',
    items: ['operations-dashboard', 'stores', 'orders', 'content', 'merchant-collaboration', 'franchisees', 'data-center'],
  },
  {
    title: '经营模块',
    items: ['rooms', 'devices', 'finance', 'store-group-buying', 'reservations'],
  },
  {
    title: '运维与配置',
    items: ['device-alert-workbench', 'device-logs', 'device-health-dashboard', 'permissions', 'operation-logs', 'insights'],
  },
];

const groupedMenus = computed(() =>
  menuGroups
    .map((group) => ({
      ...group,
      items: group.items
        .map((key) => ADMIN_MENUS.find((item) => item.name === key))
        .filter((item): item is NonNullable<typeof item> => Boolean(item))
        .filter((item) => authStore.hasPermission([item.menuPermission, item.permission])),
    }))
    .filter((group) => group.items.length > 0),
);

const menuBadges = computed<Record<string, string>>(() => ({
  stores: onlineStores.value.length > 0 ? String(onlineStores.value.length) : '',
  orders: '核心',
  content: '内容',
  'data-center': '分析',
  'device-alert-workbench': '告警',
  'store-group-buying': '经营',
}));

async function loadOnlineStores() {
  if (!authStore.hasPermission('page.store')) {
    return;
  }

  monitorLoading.value = true;

  try {
    const response = await adminStoreApi.list({
      page: 1,
      page_size: 3,
      device_online_status: 'online',
      status: 'active',
    });

    onlineStores.value = response.items.map((item) => ({
      id: item.id,
      name: item.name,
      open_status_text: item.open_status_text,
    }));
  } catch {
    onlineStores.value = [];
  } finally {
    monitorLoading.value = false;
  }
}

onMounted(() => {
  void loadOnlineStores();
});
</script>

<template>
  <div class="sidebar-shell">
    <div class="brand-block" :class="{ compact: appStore.sidebarCollapsed }">
      <div class="brand-mark">SE</div>
      <div v-if="!appStore.sidebarCollapsed" class="brand-copy">
        <strong>超级蛋壳</strong>
        <span>平台管理后台</span>
      </div>
    </div>

    <el-scrollbar class="sidebar-scroll">
      <el-menu
        class="sidebar-menu"
        :default-active="activePath"
        :collapse="appStore.sidebarCollapsed"
        :collapse-transition="false"
        router
      >
        <template v-for="group in groupedMenus" :key="group.title">
          <div v-if="!appStore.sidebarCollapsed" class="sidebar-group-title">
            {{ group.title }}
          </div>
          <el-menu-item v-for="item in group.items" :key="item.key" :index="item.path">
            <el-icon><component :is="item.icon" /></el-icon>
            <div class="menu-item-content">
              <span class="menu-title">{{ item.label }}</span>
              <span v-if="menuBadges[item.name]" class="menu-badge">
                {{ menuBadges[item.name] }}
              </span>
            </div>
          </el-menu-item>
        </template>
      </el-menu>
    </el-scrollbar>

    <div v-if="!appStore.sidebarCollapsed && authStore.hasPermission('page.store')" class="sidebar-monitor">
      <div class="sidebar-monitor__head">
        <span class="sidebar-monitor__dot" />
        <strong>实时在线门店</strong>
      </div>
      <div v-if="monitorLoading" class="sidebar-monitor__empty">正在同步门店在线状态...</div>
      <div v-else-if="onlineStores.length === 0" class="sidebar-monitor__empty">当前暂无在线门店</div>
      <div v-else class="sidebar-monitor__list">
        <div v-for="store in onlineStores" :key="store.id" class="sidebar-monitor__item">
          <div>
            <strong>{{ store.name }}</strong>
            <span>{{ store.open_status_text || '营业中' }}</span>
          </div>
          <em>在线</em>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.sidebar-group-title {
  padding: 8px 14px 10px;
  color: #94a3b8;
  font-size: 12px;
  font-weight: 700;
}

.menu-title {
  min-width: 0;
  flex: 1;
}

.menu-item-content {
  display: flex;
  min-width: 0;
  width: 100%;
  align-items: center;
  gap: 8px;
}

.menu-badge {
  flex: 0 0 auto;
  margin-left: auto;
  padding: 2px 8px;
  border-radius: 999px;
  background: rgba(14, 165, 233, 0.12);
  color: #0284c7;
  font-size: 11px;
  font-weight: 700;
  line-height: 1.4;
}

.sidebar-monitor {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 16px;
  border: 1px solid rgba(191, 219, 254, 0.76);
  border-radius: 18px;
  background: linear-gradient(180deg, rgba(248, 251, 255, 0.96), rgba(255, 255, 255, 0.98));
}

.sidebar-monitor__head {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #0f172a;
  font-size: 14px;
}

.sidebar-monitor__dot {
  width: 9px;
  height: 9px;
  border-radius: 999px;
  background: #10b981;
  box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.14);
}

.sidebar-monitor__list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.sidebar-monitor__item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 12px 14px;
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.9);
}

.sidebar-monitor__item strong,
.sidebar-monitor__item span,
.sidebar-monitor__empty {
  display: block;
}

.sidebar-monitor__item strong {
  font-size: 13px;
}

.sidebar-monitor__item span,
.sidebar-monitor__empty {
  color: #94a3b8;
  font-size: 12px;
}

.sidebar-monitor__item em {
  font-style: normal;
  color: #10b981;
  font-size: 12px;
  font-weight: 700;
}
</style>
