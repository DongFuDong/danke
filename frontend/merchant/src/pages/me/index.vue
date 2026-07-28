<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import LegacyBizIcon from '@/components/LegacyBizIcon.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import { useMerchantRole, usePermissionAccess } from '@/hooks';
import { useMerchantSessionStore, useMerchantStoreContextStore, useWalletStateStore } from '@/stores';
import { buildMerchantOperationSections } from '@/utils/merchantOperationNavigation';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, relaunch, showToast } from '@/utils/navigation';
import { authApi } from '@/api';

const sessionStore = useMerchantSessionStore();
const storeContextStore = useMerchantStoreContextStore();
const walletStore = useWalletStateStore();
const { currentRole } = useMerchantRole();
const { hasPagePermission } = usePermissionAccess();
const loggingOut = ref(false);

const roleLabelMap: Record<string, string> = {
  franchisee: '加盟商',
  manager: '店长',
  staff: '员工',
  cleaner: '保洁',
};

const profileSummary = computed(() => ({
  accountName: sessionStore.session?.accountName || '未登录账号',
  phone: sessionStore.session?.phone || '未绑定手机号',
}));

const quickLinks = computed(() =>
  buildMerchantOperationSections({
    menuPermissions: sessionStore.session?.menuPermissions || [],
    pagePermissions: sessionStore.session?.pagePermissions || [],
    actionPermissions: sessionStore.session?.actionPermissions || [],
    includeCore: false,
  }).flatMap((section) => section.entries).slice(0, 4),
);

async function loadWallet(): Promise<void> {
  if (!sessionStore.isLoggedIn) {
    return;
  }

  try {
    walletStore.setStoreId(storeContextStore.currentStoreId || '');
    await walletStore.loadWalletBundle();
  } catch {
    showToast('钱包摘要加载失败');
  }
}

function logout(): void {
  if (loggingOut.value) {
    return;
  }

  loggingOut.value = true;
  void authApi.logout().catch(() => {
    // 本地仍然要兜底清理登录态。
  }).finally(() => {
    sessionStore.logout();
    storeContextStore.clear();
    showToast('已退出登录');
    relaunch(MERCHANT_APP_ROUTES.login);
    loggingOut.value = false;
  });
}

onMounted(() => {
  void loadWallet();
});

function switchAccount(): void {
  sessionStore.logout();
  storeContextStore.clear();
  showToast('请重新登录其他账号');
  relaunch(MERCHANT_APP_ROUTES.login);
}
</script>

<template>
  <MerchantPageShell title="我的" subtitle="账号、钱包和常用运营入口">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.me')"
      title="无法访问个人中心"
      description="当前账号没有查看个人中心的权限。"
    />
    <template v-else>
      <view class="profile-card page-panel">
        <view class="profile-card__avatar">商</view>
        <view class="profile-card__body">
          <text class="profile-card__name">{{ profileSummary.accountName }}</text>
          <text class="profile-card__meta">{{ roleLabelMap[currentRole] || '商户' }} · {{ storeContextStore.currentStoreName || '未选择门店' }}</text>
          <text class="profile-card__meta">{{ profileSummary.phone }}</text>
        </view>
        <view class="profile-card__badge">已登录</view>
      </view>

      <view class="balance-card page-panel">
        <text class="balance-card__title">我的余额</text>
        <text class="balance-card__amount">¥ {{ walletStore.balanceText }}</text>
        <text class="balance-card__desc">余额、提现、流水都跟随当前门店上下文</text>
      </view>

      <SectionCard title="账号信息" subtitle="当前登录账号与门店上下文">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">账号</text>
            <text class="kv-row__value">{{ profileSummary.accountName }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">手机号</text>
            <text class="kv-row__value">{{ profileSummary.phone }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">当前角色</text>
            <text class="kv-row__value">{{ roleLabelMap[currentRole] || '商户' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">当前门店</text>
            <text class="kv-row__value">{{ storeContextStore.currentStoreName || '未选择门店' }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="常用入口" subtitle="进入钱包、门店和协同页面">
        <view class="merchant-icon-grid">
          <button class="merchant-icon-item" @tap="navigateTo('/pages/wallet/index')">
            <LegacyBizIcon title="余额管理" tone="finance" />
            <text class="merchant-icon-item__label">余额管理</text>
          </button>
          <button
            v-for="item in quickLinks"
            :key="item.key"
            class="merchant-icon-item"
            @tap="navigateTo(item.route)"
          >
            <LegacyBizIcon :title="item.title" tone="store" />
            <text class="merchant-icon-item__label">{{ item.title }}</text>
          </button>
        </view>
      </SectionCard>

      <view class="action-column">
        <button class="ghost-btn action-column__button" @tap="switchAccount">切换账号</button>
        <button class="primary-btn action-column__button" :disabled="loggingOut" @tap="logout">{{ loggingOut ? '退出中...' : '退出登录' }}</button>
      </view>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.profile-card {
  display: flex;
  align-items: center;
  gap: 22rpx;
  padding: 28rpx 24rpx;
  position: relative;
  background: linear-gradient(180deg, rgba(255, 250, 244, 0.98) 0%, #ffffff 100%);
}

.profile-card__avatar {
  width: 96rpx;
  height: 96rpx;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(180deg, #ffd79f 0%, #ffb65a 100%);
  color: #fff;
  font-size: 34rpx;
  font-weight: 800;
  box-shadow: var(--merchant-shadow-soft);
}

.profile-card__body {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  flex: 1;
}

.profile-card__name,
.profile-card__meta {
  display: block;
}

.profile-card__name {
  font-size: 34rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.profile-card__meta {
  font-size: 24rpx;
  color: var(--merchant-muted);
  line-height: 1.5;
}

.profile-card__badge {
  align-self: flex-start;
  min-height: 52rpx;
  padding: 0 20rpx;
  border-radius: 999rpx;
  background: rgba(255, 244, 227, 0.98);
  color: var(--merchant-primary);
  font-size: 22rpx;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
}

.balance-card {
  min-height: 220rpx;
  padding: 30rpx 24rpx;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 20rpx;
}

.balance-card__title {
  font-size: 34rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.balance-card__amount {
  font-size: 78rpx;
  font-weight: 700;
  color: var(--merchant-primary-strong);
}

.balance-card__desc {
  font-size: 22rpx;
  color: var(--merchant-muted);
  text-align: center;
  line-height: 1.5;
}

.action-column {
  padding: 18rpx 0 8rpx;
  display: flex;
  flex-direction: column;
  gap: 18rpx;
  align-items: center;
}

.action-column__button {
  width: 100%;
}
</style>
