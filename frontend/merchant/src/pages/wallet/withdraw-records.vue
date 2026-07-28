<script setup lang="ts">
import { computed, ref } from 'vue';
import { onPullDownRefresh, onReachBottom, onShow } from '@dcloudio/uni-app';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useWalletStateStore } from '@/stores';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, navigateBackOrTo, showToast } from '@/utils/navigation';
import type { Store } from '@/api';

const walletStore = useWalletStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();
const hasBootstrapped = ref(false);

const hasMore = computed(() => {
  const totalPages = Number(walletStore.withdrawMeta.total_pages || 0);
  if (!totalPages) {
    return false;
  }

  return walletStore.withdrawPage < totalPages;
});
const hasWithdrawData = computed(() => walletStore.withdrawItems.length > 0);
const hasPartialSyncError = computed(() => Boolean(walletStore.error) && hasWithdrawData.value);
const summaryRows = computed(() => [
  { label: '当前门店', value: currentStoreSummary.value.storeName || '未选择门店' },
  { label: '可提现余额', value: `￥${walletStore.withdrawBalanceText}` },
  { label: '单笔范围', value: `￥${walletStore.withdrawMinText} - ￥${walletStore.withdrawMaxText}` },
  { label: '分页进度', value: `${walletStore.withdrawPage} / ${Number(walletStore.withdrawMeta.total_pages || walletStore.withdrawPage || 1)}` },
]);

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function refreshWithdraws(showSuccess = false): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    stopPullRefresh();
    return;
  }

  walletStore.setStoreId(storeId);

  try {
    await Promise.all([walletStore.loadSummary(), walletStore.loadWithdrawPage(1)]);
    if (showSuccess) {
      showToast('提现记录已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '提现记录加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshWithdraws();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

async function loadMore(): Promise<void> {
  try {
    await walletStore.loadMoreWithdraws();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '更多提现记录加载失败');
  }
}

function retryLoad(): void {
  void refreshWithdraws();
}

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshWithdraws();
});

onPullDownRefresh(() => {
  void refreshWithdraws(true);
});

onReachBottom(() => {
  if (!hasMore.value || walletStore.loading || walletStore.loadingMoreWithdraws) {
    return;
  }

  void loadMore();
});
</script>

<template>
  <MerchantPageShell
    title="提现记录"
    subtitle="提现记录跟随当前门店加载，并保留分页和下拉刷新能力"
    :fallback-route="MERCHANT_APP_ROUTES.wallet"
  >
    <PermissionEmptyState
      v-if="!hasPagePermission('page.wallet')"
      title="无法访问提现记录"
      description="当前账号没有查看提现记录页面的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <view v-if="hasPartialSyncError" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">提现记录已回显，但本次同步失败</text>
          <text class="soft-alert__desc">{{ walletStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新同步</button>
          <button class="ghost-btn" @tap="navigateBackOrTo(MERCHANT_APP_ROUTES.wallet, 'redirect')" @click="navigateBackOrTo(MERCHANT_APP_ROUTES.wallet, 'redirect')">返回钱包</button>
        </view>
      </view>

      <SectionCard title="提现摘要" :subtitle="currentStoreSummary.storeName || '当前门店'">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">可提现余额</text>
            <text class="kv-row__value">￥{{ walletStore.withdrawBalanceText }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">单笔提现范围</text>
            <text class="kv-row__value">￥{{ walletStore.withdrawMinText }} - ￥{{ walletStore.withdrawMaxText }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="当前上下文" subtitle="确认当前提现记录属于当前门店钱包上下文">
        <view class="kv-list">
          <view v-for="item in summaryRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text class="kv-row__value">{{ item.value }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">同步状态</text>
            <text class="kv-row__value">{{ hasPartialSyncError ? '已回显，但同步异常' : '已正常同步' }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="提现记录列表">
        <view v-if="walletStore.loading && !hasWithdrawData" class="placeholder-text">提现记录加载中...</view>
        <view v-else-if="walletStore.error && !hasWithdrawData" class="state-block">
          <text class="placeholder-text">{{ walletStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="retryLoad">重新加载</button>
        </view>
        <view v-else-if="walletStore.withdrawItems.length === 0" class="placeholder-text">当前门店暂无提现记录。</view>
        <view v-else class="flow-list">
          <view v-for="item in walletStore.withdrawItems" :key="item.id" class="flow-card page-panel">
            <text class="flow-card__title">{{ item.typeText }}</text>
            <text class="flow-card__amount">{{ item.amountText }}</text>
            <text class="flow-card__meta">{{ item.remark || '无备注' }}</text>
            <text class="flow-card__meta">{{ item.createdAt }}</text>
          </view>
          <button class="ghost-btn" :disabled="!hasMore || walletStore.loadingMoreWithdraws" @tap="loadMore" @click="loadMore">
            {{ walletStore.loadingMoreWithdraws ? '加载中...' : hasMore ? '加载更多' : '没有更多了' }}
          </button>
        </view>
      </SectionCard>

      <SectionCard title="快捷入口" subtitle="继续提现、查看余额流水或返回钱包总览">
        <view class="shortcut-grid">
          <button class="ghost-btn shortcut-btn" @tap="navigateBackOrTo(MERCHANT_APP_ROUTES.wallet, 'redirect')" @click="navigateBackOrTo(MERCHANT_APP_ROUTES.wallet, 'redirect')">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">返回钱包</text>
              <text class="shortcut-btn__desc">回到钱包总览继续查看摘要数据</text>
            </view>
          </button>
          <button class="ghost-btn shortcut-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.walletWithdraw)" @click="navigateTo(MERCHANT_APP_ROUTES.walletWithdraw)">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">继续提现</text>
              <text class="shortcut-btn__desc">发起新的提现申请并观察记录回显</text>
            </view>
          </button>
          <button class="ghost-btn shortcut-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.walletLedger)" @click="navigateTo(MERCHANT_APP_ROUTES.walletLedger)">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">余额流水</text>
              <text class="shortcut-btn__desc">核对提现前后的余额流水变化</text>
            </view>
          </button>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.flow-list,
.state-block {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.flow-card {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  padding: 20rpx;
}

.flow-card__title,
.flow-card__amount {
  font-size: 24rpx;
  font-weight: 600;
}

.flow-card__meta {
  font-size: 22rpx;
  color: var(--merchant-muted);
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

.state-block__action {
  align-self: flex-start;
}
</style>
