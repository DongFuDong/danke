<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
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
const { hasActionPermission, hasPagePermission } = usePermissionAccess();
const hasBootstrapped = ref(false);

const form = reactive({
  amount: '',
  remark: '',
});

const withdrawMin = computed(() => Number(walletStore.withdrawMinText || '0'));
const withdrawMax = computed(() => Number(walletStore.withdrawMaxText || '0'));
const withdrawBalance = computed(() => Number(walletStore.withdrawBalanceText || '0'));
const canSubmit = computed(() =>
  hasActionPermission('finance.withdraw.create')
  || hasActionPermission('wallet.withdraw.create')
  || hasActionPermission('store.update')
);
const hasWalletData = computed(() =>
  walletStore.balanceText !== '0.00'
  || walletStore.withdrawBalanceText !== '0.00'
  || walletStore.withdrawItems.length > 0
  || walletStore.ledgerItems.length > 0,
);
const hasPartialSyncError = computed(() => Boolean(walletStore.error) && hasWalletData.value);
const amountPreview = computed(() => {
  const amount = Number(form.amount);
  return Number.isFinite(amount) && amount > 0 ? amount.toFixed(2) : '0.00';
});

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function loadWallet(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    return;
  }

  walletStore.setStoreId(storeId);
  await walletStore.loadWalletBundle();
}

async function refreshWallet(showSuccess = false): Promise<void> {
  try {
    await loadWallet();
    if (showSuccess && !walletStore.error) {
      showToast('提现信息已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '钱包信息加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function submitWithdraw(): Promise<void> {
  const amount = Number(form.amount);
  if (!Number.isFinite(amount) || amount <= 0) {
    showToast('请输入有效提现金额');
    return;
  }

  if (withdrawMin.value > 0 && amount < withdrawMin.value) {
    showToast(`单笔提现金额至少 ¥${walletStore.withdrawMinText}`);
    return;
  }

  if (withdrawMax.value > 0 && amount > withdrawMax.value) {
    showToast(`单笔提现金额最多为 ¥${walletStore.withdrawMaxText}`);
    return;
  }

  if (withdrawBalance.value > 0 && amount > withdrawBalance.value) {
    showToast('提现金额不能超过当前可提现余额');
    return;
  }

  try {
    await walletStore.submitWithdraw({
      amount,
      money: amount,
      remark: form.remark,
      store_id: currentStoreSummary.value.storeId,
    });
    showToast('提现申请已提交');
    form.amount = '';
    form.remark = '';
    await refreshWallet();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '提现申请失败');
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshWallet();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshWallet();
});

onPullDownRefresh(() => {
  void refreshWallet(true);
});
</script>

<template>
  <MerchantPageShell title="提现申请" :fallback-route="MERCHANT_APP_ROUTES.wallet">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.wallet')"
      title="无法访问提现申请"
      description="当前账号没有查看提现页面的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <view v-if="hasPartialSyncError" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">提现信息已回显，但本次同步失败</text>
          <text class="soft-alert__desc">{{ walletStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="refreshWallet(true)" @click="refreshWallet(true)">重新同步</button>
          <button class="ghost-btn" @tap="navigateBackOrTo(MERCHANT_APP_ROUTES.wallet, 'redirect')" @click="navigateBackOrTo(MERCHANT_APP_ROUTES.wallet, 'redirect')">返回钱包</button>
        </view>
      </view>

      <view class="wallet-summary page-panel">
        <text class="wallet-summary__title">可提现余额</text>
        <text class="wallet-summary__amount">¥{{ walletStore.withdrawBalanceText }}</text>
        <text class="wallet-summary__meta">当前门店：{{ currentStoreSummary.storeName || '未选择门店' }}</text>
        <text class="wallet-summary__meta">单笔范围：¥{{ walletStore.withdrawMinText }} - ¥{{ walletStore.withdrawMaxText }}</text>
      </view>

      <SectionCard title="当前上下文" subtitle="确认本次提现申请属于当前门店的钱包上下文">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">当前门店</text>
            <text class="kv-row__value">{{ currentStoreSummary.storeName || '未选择门店' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">当前余额</text>
            <text class="kv-row__value">￥{{ walletStore.balanceText }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">可提现余额</text>
            <text class="kv-row__value">￥{{ walletStore.withdrawBalanceText }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">同步状态</text>
            <text class="kv-row__value">{{ hasPartialSyncError ? '已回显，但同步异常' : '已正常同步' }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="提交提现">
        <view class="form-list">
          <view class="form-item">
            <text class="form-item__label">提现金额</text>
            <input v-model="form.amount" class="text-input" type="digit" placeholder="请输入提现金额" />
          </view>
          <view class="form-item">
            <text class="form-item__label">备注</text>
            <textarea v-model="form.remark" class="textarea-input" placeholder="选填提现备注" />
          </view>
        </view>
        <view class="preview-card">
          <text class="preview-card__label">预计提交金额</text>
          <text class="preview-card__value">￥{{ amountPreview }}</text>
          <text class="preview-card__desc">提交后会自动刷新钱包摘要、提现记录和余额流水。</text>
        </view>
        <button
          class="primary-btn submit-btn"
          :disabled="walletStore.submitting || !canSubmit"
          @tap="submitWithdraw"
        >
          提交提现申请
        </button>
      </SectionCard>

      <SectionCard title="快捷入口" subtitle="提现后继续核对记录和余额变化">
        <view class="shortcut-grid">
          <button class="ghost-btn shortcut-btn" @tap="navigateBackOrTo(MERCHANT_APP_ROUTES.wallet, 'redirect')" @click="navigateBackOrTo(MERCHANT_APP_ROUTES.wallet, 'redirect')">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">返回钱包</text>
              <text class="shortcut-btn__desc">回到总览查看余额和最近流水</text>
            </view>
          </button>
          <button class="ghost-btn shortcut-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.walletWithdrawRecords)" @click="navigateTo(MERCHANT_APP_ROUTES.walletWithdrawRecords)">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">提现记录</text>
              <text class="shortcut-btn__desc">查看申请结果与处理进度</text>
            </view>
          </button>
          <button class="ghost-btn shortcut-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.walletLedger)" @click="navigateTo(MERCHANT_APP_ROUTES.walletLedger)">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">余额流水</text>
              <text class="shortcut-btn__desc">核对余额变化是否已经同步入账</text>
            </view>
          </button>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.wallet-summary {
  padding: 28rpx 24rpx 32rpx;
  display: flex;
  flex-direction: column;
  gap: 16rpx;
  align-items: center;
}

.wallet-summary__title {
  font-size: 34rpx;
  font-weight: 700;
}

.wallet-summary__amount {
  font-size: 80rpx;
  font-weight: 700;
  color: var(--merchant-primary);
}

.wallet-summary__meta {
  font-size: 24rpx;
  color: var(--merchant-muted);
}

.form-list {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.form-item {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}

.form-item__label {
  font-size: 24rpx;
  color: var(--merchant-text-strong);
  font-weight: 600;
}

.preview-card {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  margin-top: 8rpx;
  padding: 18rpx;
  border-radius: 22rpx;
  background: rgba(255, 249, 244, 0.96);
  border: 1rpx solid rgba(255, 163, 88, 0.12);
}

.preview-card__label {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.preview-card__value {
  font-size: 34rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.preview-card__desc {
  font-size: 22rpx;
  line-height: 1.5;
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

.submit-btn {
  margin-top: 10rpx;
}
</style>
