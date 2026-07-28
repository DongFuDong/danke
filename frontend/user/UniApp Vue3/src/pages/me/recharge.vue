<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { walletApi } from '@/api';
import { AmountInfoBar, AppPageShell, PageListStatus, PageSectionCard } from '@/components';
import { useMemberAssetStore } from '@/stores';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import { trackEvent } from '@/utils/telemetry';
import { usePageState } from '@/hooks';
import { toRechargePlanCard, type RechargePlanCard } from '@/types';

const memberAssetStore = useMemberAssetStore();
const pageState = usePageState();
const plans = ref<RechargePlanCard[]>([]);
const selectedPlanId = ref('');

const selectedPlan = computed(() => plans.value.find((item) => item.id === selectedPlanId.value) || null);

async function loadPlans() {
  pageState.setLoading(true);
  pageState.setError('');

  try {
    const response = await walletApi.listRechargePlans({
      scene: 'user-center',
    });

    plans.value = response.items.map(toRechargePlanCard);
    selectedPlanId.value = plans.value[0]?.id || '';
    pageState.setEmpty(plans.value.length === 0);
  } catch (error) {
    pageState.setError(error instanceof Error ? error.message : '充值方案加载失败');
  } finally {
    pageState.setLoading(false);
  }
}

async function createRechargeOrder() {
  if (!selectedPlan.value) {
    showToast('请先选择充值方案');
    return;
  }

  try {
    await walletApi.createRechargeOrder({
      plan_id: selectedPlan.value.id,
    });
    showToast('充值订单已创建', 'success');
    navigateTo(USER_APP_ROUTES.meRechargeOrders);
  } catch (error) {
    showToast(error instanceof Error ? error.message : '充值下单失败');
  }
}

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.meRecharge,
  });
  void loadPlans();
});
</script>

<template>
  <AppPageShell title="充值中心" subtitle="选择储值方案并创建充值订单。">
    <AmountInfoBar
      title="当前余额"
      :value="memberAssetStore.summary.balanceText"
      detail="当前可用于消费抵扣的账户余额。"
    />

    <PageListStatus
      :loading="pageState.loading.value"
      :error="pageState.error.value"
      :empty="!pageState.loading.value && pageState.empty.value"
      empty-title="暂无充值方案"
      empty-description="当前还没有启用中的储值方案，请稍后再试。"
      @retry="loadPlans"
    />

    <view v-if="!pageState.loading.value && !pageState.error.value && !pageState.empty.value" class="list-stack">
      <PageSectionCard title="充值方案" description="选择适合你的储值方案，充值后可在结算页直接使用余额抵扣。">
        <view class="plan-list">
          <view
            v-for="plan in plans"
            :key="plan.id"
            class="plan-card"
            :class="{ 'plan-card--active': selectedPlanId === plan.id }"
            @tap="selectedPlanId = plan.id"
          >
            <view class="plan-card__title">{{ plan.title }}</view>
            <view class="plan-card__amount">{{ plan.amountText }}</view>
            <view class="plan-card__bonus">{{ plan.bonusText }}</view>
            <view class="plan-card__button">{{ selectedPlanId === plan.id ? '已选择' : '选择方案' }}</view>
          </view>
        </view>
      </PageSectionCard>

      <button class="submit-button" @tap="createRechargeOrder">创建充值订单</button>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.list-stack {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
}

.plan-list {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18rpx;
}

.plan-card {
  display: flex;
  flex-direction: column;
  gap: 14rpx;
  min-height: 210rpx;
  padding: 24rpx 22rpx;
  border-radius: 24rpx;
  background: #fff9f4;
  border: 1rpx solid #f1ebe2;
}

.plan-card--active {
  border-color: #ffb327;
  background: #fff2dd;
}

.plan-card__title {
  color: #231815;
  font-size: 28rpx;
  font-weight: 800;
}

.plan-card__amount {
  color: #ff9800;
  font-size: 40rpx;
  font-weight: 900;
}

.plan-card__bonus {
  color: #8a807a;
  font-size: 24rpx;
  line-height: 1.5;
}

.plan-card__button,
.submit-button {
  min-height: 62rpx;
  border: none;
  border-radius: 16rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24rpx;
  font-weight: 800;
}

.plan-card__button {
  margin-top: auto;
  background: rgba(255, 255, 255, 0.92);
  color: #ef5a36;
}

.submit-button {
  min-height: 88rpx;
  background: linear-gradient(135deg, #ffb327 0%, #ff9800 100%);
  color: #ffffff;
}
</style>
