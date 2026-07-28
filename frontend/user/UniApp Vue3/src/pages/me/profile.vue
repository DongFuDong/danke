<script setup lang="ts">
import { computed, onMounted } from 'vue';
import AppPageShell from '@/components/app/AppPageShell.vue';
import AmountInfoBar from '@/components/AmountInfoBar.vue';
import OrderStatusBlock from '@/components/OrderStatusBlock.vue';
import PageSectionCard from '@/components/PageSectionCard.vue';
import { useAuthStore, useMemberAssetStore } from '@/stores';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { copyText, navigateTo, showToast } from '@/utils/navigation';
import { trackEvent } from '@/utils/telemetry';

const authStore = useAuthStore();
const memberAssetStore = useMemberAssetStore();

const profile = computed(() => authStore.profile);
const summary = computed(() => memberAssetStore.summary);
const mobileText = computed(() => profile.value?.mobile || '未绑定手机号');
const levelText = computed(() => summary.value.levelName || '普通会员');
const totalMoneyText = computed(() => `¥${Number(profile.value?.totalMoney || profile.value?.total_money || 0).toFixed(2)}`);

async function refreshProfile() {
  try {
    await authStore.refreshProfile();
    await memberAssetStore.refresh().catch(() => null);
    showToast('资料已刷新', 'success');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '资料刷新失败');
  }
}

async function copyMobile() {
  const success = await copyText(mobileText.value);
  showToast(success ? '手机号已复制' : '复制失败');
}

function goLoginOrBind() {
  navigateTo(USER_APP_ROUTES.login);
}

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.meProfile,
  });
});
</script>

<template>
  <AppPageShell title="会员资料" subtitle="查看当前账号的会员等级、手机号和资产摘要。">
    <OrderStatusBlock title="会员昵称" :status-text="summary.nickname" :detail="levelText" />
    <OrderStatusBlock
      title="手机号"
      :status-text="mobileText"
      :detail="authStore.requiresBindMobile ? '当前账号仍需绑定手机号。' : '当前账号已完成登录，可继续使用。'"
    />

    <view class="amount-grid">
      <AmountInfoBar title="账户余额" :value="summary.balanceText" detail="当前可用于下单和消费抵扣的余额。" />
      <AmountInfoBar title="累计消费" :value="totalMoneyText" detail="来自会员档案中的历史累计消费金额。" />
      <AmountInfoBar title="当前积分" :value="String(summary.points)" :detail="`当前可用优惠券 ${summary.couponCount} 张`" />
    </view>

    <PageSectionCard title="资料操作" description="支持刷新资料、复制手机号和重新进入登录授权。">
      <view class="profile-note">卡包数量：{{ summary.memberCardCount }} 张</view>
      <view class="profile-note">优惠券数量：{{ summary.couponCount }} 张</view>
      <view class="profile-actions">
        <button class="profile-actions__button" @tap="refreshProfile">刷新资料</button>
        <button class="profile-actions__button" @tap="copyMobile">复制手机号</button>
        <button class="profile-actions__button" @tap="goLoginOrBind">
          {{ authStore.isLoggedIn ? '重新登录' : '去登录' }}
        </button>
      </view>
    </PageSectionCard>
  </AppPageShell>
</template>

<style scoped lang="scss">
.amount-grid {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
}

.profile-note {
  font-size: 24rpx;
  color: #475569;
  line-height: 1.7;
}

.profile-actions {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16rpx;
  margin-top: 20rpx;
}

.profile-actions__button {
  min-height: 72rpx;
  border-radius: 18rpx;
  border: 1rpx solid #d7e3f2;
  background: #f8fbff;
  color: #0f172a;
  font-size: 24rpx;
  font-weight: 600;
}
</style>
