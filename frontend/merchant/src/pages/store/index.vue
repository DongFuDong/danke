<script setup lang="ts">
import { computed, ref } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import LegacyBizIcon from '@/components/LegacyBizIcon.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSubpageHero from '@/components/StoreSubpageHero.vue';
import StoreModuleTabs from '@/components/StoreModuleTabs.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useStoreConfigStateStore } from '@/stores';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import { getStoreBusinessStatusText, getStoreBusinessStatusTone } from '@/utils/storeStatus';
import type { Store } from '@/api';

const storeConfigStore = useStoreConfigStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();
const hasBootstrapped = ref(false);

const navItems = [
  { title: '门店资料', route: MERCHANT_APP_ROUTES.storeProfile, description: '门店名称、地址、联系方式、媒体' },
  { title: '营业状态', route: MERCHANT_APP_ROUTES.storeBusiness, description: '营业状态、营业时间与校验' },
  { title: '房间列表', route: MERCHANT_APP_ROUTES.storeRooms, description: '房型、房间状态与基础摘要' },
  { title: '价格规则', route: MERCHANT_APP_ROUTES.storePricing, description: '套餐价和分时规则摘要' },
];

const profile = computed(() => storeConfigStore.profile);
const businessStatusText = computed(() =>
  profile.value?.businessStatusText || getStoreBusinessStatusText(currentStoreSummary.value.storeStatus, '未设置'),
);
const businessStatusTone = computed(() => getStoreBusinessStatusTone(businessStatusText.value));
const roomCount = computed(() => `${storeConfigStore.rooms.length} 间`);
const pricingCount = computed(() => `${storeConfigStore.pricingCards.length} 条`);
const hasBundleData = computed(() => Boolean(profile.value) || storeConfigStore.rooms.length > 0 || storeConfigStore.pricingCards.length > 0);
const hasPartialSyncError = computed(() => Boolean(storeConfigStore.error) && hasBundleData.value);
const overviewCards = computed(() => [
  {
    key: 'status',
    label: '营业状态',
    value: businessStatusText.value,
    hint: '资料、营业与房态统一跟随当前门店',
  },
  {
    key: 'rooms',
    label: '房间数量',
    value: roomCount.value,
    hint: '房型、房间状态和看板入口',
  },
  {
    key: 'pricing',
    label: '价格规则',
    value: pricingCount.value,
    hint: '套餐价和分时规则统一查看',
  },
]);
const contextRows = computed(() => [
  {
    label: '当前门店',
    value: profile.value?.storeName || currentStoreSummary.value.storeName || '未选择门店',
  },
  {
    label: '当前状态',
    value: businessStatusText.value,
  },
  {
    label: '同步情况',
    value: hasPartialSyncError.value ? '部分同步失败，但已有数据可继续查看' : '当前门店配置已就绪',
  },
]);
const storeShortcuts = computed(() => [
  {
    key: 'profile',
    label: '门店资料',
    desc: '维护门店名称、地址、图片和联系电话',
    route: MERCHANT_APP_ROUTES.storeProfile,
  },
  {
    key: 'business',
    label: '营业状态',
    desc: '查看营业时段并执行营业校验',
    route: MERCHANT_APP_ROUTES.storeBusiness,
  },
  {
    key: 'rooms',
    label: '房间列表',
    desc: '按房型查看房间和状态摘要',
    route: MERCHANT_APP_ROUTES.storeRooms,
  },
  {
    key: 'pricing',
    label: '价格规则',
    desc: '查看套餐价和分时规则口径',
    route: MERCHANT_APP_ROUTES.storePricing,
  },
]);

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function loadBundle(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    return;
  }

  storeConfigStore.setStoreId(storeId);
  await storeConfigStore.loadStoreBundle(storeId);
}

async function refreshBundle(showSuccess = false): Promise<void> {
  try {
    await loadBundle();
    if (showSuccess && !storeConfigStore.error) {
      showToast('门店配置已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '门店配置加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshBundle();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

function retryLoad(): void {
  void refreshBundle();
}

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshBundle();
});

onPullDownRefresh(() => {
  void refreshBundle(true);
});
</script>

<template>
  <MerchantPageShell title="门店配置" subtitle="按当前门店统一承接资料、营业、房间和价格规则">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.store')"
      title="无法访问门店配置"
      description="当前账号没有查看门店配置页的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <StoreModuleTabs />

      <StoreSubpageHero
        icon-title="门店配置"
        :title="profile?.storeName || currentStoreSummary.storeName || '未选择门店'"
        description="把门店资料、营业状态、房间与价格规则收拢到同一套管理路径里。"
        :cards="overviewCards"
      >
        <template #aside>
          <text class="status-tag" :class="`status-tag--${businessStatusTone}`">
            {{ businessStatusText }}
          </text>
        </template>
        <template #actions>
          <view class="shortcut-grid">
            <button
              v-for="item in storeShortcuts"
              :key="item.key"
              class="ghost-btn shortcut-btn"
              @tap="navigateTo(item.route)"
              @click="navigateTo(item.route)"
            >
              <view class="shortcut-btn__copy">
                <text class="shortcut-btn__title">{{ item.label }}</text>
                <text class="shortcut-btn__desc">{{ item.desc }}</text>
              </view>
            </button>
          </view>
        </template>
      </StoreSubpageHero>

      <view v-if="hasPartialSyncError && !storeConfigStore.loading" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">门店总览数据未完全同步</text>
          <text class="soft-alert__desc">{{ storeConfigStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="retryLoad">重新加载</button>
          <button class="ghost-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.storeRooms)" @click="navigateTo(MERCHANT_APP_ROUTES.storeRooms)">先看房间列表</button>
        </view>
      </view>

      <SectionCard title="当前门店" subtitle="门店资料、状态、房间和价格规则统一跟随当前门店">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">门店名称</text>
            <text class="kv-row__value">{{ profile?.storeName || currentStoreSummary.storeName || '未选择门店' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">营业状态</text>
            <text class="kv-row__value">{{ businessStatusText }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">房间数量</text>
            <text class="kv-row__value">{{ roomCount }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">价格规则</text>
            <text class="kv-row__value">{{ pricingCount }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="配置入口">
        <view class="nav-grid">
          <button
            v-for="item in navItems"
            :key="item.route"
            class="nav-card page-panel"
            @tap="navigateTo(item.route)"
          >
            <view class="nav-card__head">
              <LegacyBizIcon :title="item.title" tone="store" />
              <view class="nav-card__head-text">
                <text class="nav-card__title">{{ item.title }}</text>
                <text class="nav-card__desc">{{ item.description }}</text>
              </view>
            </view>
            <text class="nav-card__cta">进入配置</text>
          </button>
        </view>
      </SectionCard>

      <SectionCard title="上下文说明" subtitle="确认当前操作落在哪个门店上下文下">
        <view class="kv-list">
          <view v-for="item in contextRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text class="kv-row__value">{{ item.value }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="加载状态">
        <text class="placeholder-text" v-if="storeConfigStore.loading">门店配置加载中...</text>
        <view v-else-if="storeConfigStore.error && !hasBundleData" class="state-block">
          <text class="placeholder-text">{{ storeConfigStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="retryLoad">重新加载</button>
        </view>
        <text class="placeholder-text" v-else>{{ hasPartialSyncError ? '当前门店已有可用数据，可先进入子页面继续查看。' : '当前门店配置已就绪，可继续进入各子页面编辑或查看。' }}</text>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.nav-grid,
.state-block {
  display: grid;
  gap: 16rpx;
}

.nav-grid {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.state-block {
  justify-items: start;
}

.nav-card {
  position: relative;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  gap: 14rpx;
  padding: 22rpx 20rpx;
  text-align: left;
  background: linear-gradient(180deg, rgba(255, 250, 245, 0.98) 0%, #ffffff 100%);
}

.nav-card::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 8rpx;
  background: linear-gradient(180deg, #ffbd62 0%, #ff8a19 100%);
}

.nav-card__head {
  display: flex;
  align-items: center;
  gap: 14rpx;
}

.nav-card__head-text {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 8rpx;
}

.nav-card__title {
  font-size: 26rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.nav-card__desc {
  font-size: 22rpx;
  color: var(--merchant-muted);
  line-height: 1.5;
}

.nav-card__cta {
  font-size: 22rpx;
  color: var(--merchant-primary);
  font-weight: 700;
}

.shortcut-btn {
  min-height: 124rpx;
  padding: 20rpx 22rpx;
  justify-content: flex-start;
  border-radius: 24rpx;
}

.shortcut-btn__copy {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  align-items: flex-start;
  text-align: left;
}

.shortcut-btn__title {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.shortcut-btn__desc {
  font-size: 22rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}
</style>
