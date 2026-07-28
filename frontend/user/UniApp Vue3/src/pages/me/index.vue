<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { onShow } from '@dcloudio/uni-app';
import { messageApi } from '@/api';
import {
  AppPageShell,
  MemberAssetPanel,
  PageSectionCard,
  QuickActionGrid,
  type QuickActionItem,
} from '@/components';
import { useAuthStore, useMemberAssetStore } from '@/stores';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo, switchTab } from '@/utils/navigation';
import { trackEvent } from '@/utils/telemetry';

interface MenuEntry {
  key: string;
  title: string;
  description: string;
  route: string;
  tab?: boolean;
}

const authStore = useAuthStore();
const memberAssetStore = useMemberAssetStore();
const unreadCount = ref(0);
const loading = ref(false);
const apiFailed = ref(false);

const summary = computed(() => memberAssetStore.summary);

const assetRoutes = computed<MenuEntry[]>(() => [
  {
    key: 'coupons',
    title: '卡券',
    description: `当前可用 ${summary.value.couponCount} 张`,
    route: USER_APP_ROUTES.meCoupons,
  },
  {
    key: 'member-cards',
    title: '卡包',
    description: `当前持有 ${summary.value.memberCardCount} 张`,
    route: USER_APP_ROUTES.meMemberCards,
  },
  {
    key: 'wallet',
    title: '储值余额',
    description: `账户余额 ${summary.value.balanceText}`,
    route: USER_APP_ROUTES.meWalletFlows,
  },
  {
    key: 'points',
    title: '积分中心',
    description: `当前积分 ${summary.value.points}`,
    route: USER_APP_ROUTES.mePointsFlows,
  },
]);

const serviceRoutes: MenuEntry[] = [
  {
    key: 'orders',
    title: '我的订单',
    description: '查看预约、支付与消费记录',
    route: USER_APP_ROUTES.order,
    tab: true,
  },
  {
    key: 'profile',
    title: '会员资料',
    description: '查看昵称、手机号与会员等级',
    route: USER_APP_ROUTES.meProfile,
  },
  {
    key: 'recharge',
    title: '充值中心',
    description: '查看充值方案与充值记录',
    route: USER_APP_ROUTES.meRecharge,
  },
  {
    key: 'messages',
    title: '消息中心',
    description: '系统通知、订单提醒与权益更新',
    route: USER_APP_ROUTES.contentMessages,
  },
  {
    key: 'faq',
    title: '常见问题',
    description: '预约、支付、卡券使用说明',
    route: USER_APP_ROUTES.contentFaq,
  },
  {
    key: 'share',
    title: '分享访客',
    description: '查看订单侧的访客分享入口',
    route: USER_APP_ROUTES.mediaShareVisitors,
  },
];

const toolEntries = computed<QuickActionItem[]>(() => [
  { key: 'coupons', title: '团购兑换', iconText: '兑' },
  { key: 'orders', title: '我的订单', iconText: '单' },
  { key: 'recharge', title: '充值中心', iconText: '充' },
  { key: 'faq', title: '使用帮助', iconText: '助' },
]);

async function refreshAssets() {
  loading.value = true;
  apiFailed.value = false;

  try {
    if (!authStore.isLoggedIn) {
      memberAssetStore.applyProfile(authStore.profile);
    } else {
      await memberAssetStore.refresh().catch(() => {
        apiFailed.value = true;
        memberAssetStore.applyProfile(authStore.profile);
      });
    }

    const summaryResponse = await messageApi.unreadSummary().catch(() => null);
    unreadCount.value = summaryResponse?.unreadCount || 0;
  } finally {
    loading.value = false;
  }
}

function openRoute(item: MenuEntry) {
  if (item.tab) {
    switchTab(item.route);
    return;
  }

  navigateTo(item.route);
}

function openLogin() {
  navigateTo(USER_APP_ROUTES.login);
}

function handleToolSelect(item: QuickActionItem) {
  if (item.key === 'coupons') {
    navigateTo(`${USER_APP_ROUTES.meCoupons}?tab=exchange`);
    return;
  }
  if (item.key === 'orders') {
    switchTab(USER_APP_ROUTES.order);
    return;
  }
  if (item.key === 'recharge') {
    navigateTo(USER_APP_ROUTES.meRecharge);
    return;
  }
  navigateTo(USER_APP_ROUTES.contentFaq);
}

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.me,
  });
});

onShow(() => {
  void refreshAssets();
});
</script>

<template>
  <AppPageShell title="个人中心" subtitle="会员资产、卡券、储值、积分和常用服务，都收在这里。">
    <view class="profile-hero">
      <view class="profile-hero__top">
        <view class="profile-hero__avatar">
          <image v-if="summary.avatar" :src="summary.avatar" class="profile-hero__avatar-image" mode="aspectFill" />
          <text v-else>我</text>
        </view>
        <view class="profile-hero__main">
          <view class="profile-hero__name">{{ summary.nickname }}</view>
          <view class="profile-hero__level">{{ authStore.isLoggedIn ? summary.levelName : '登录后查看会员等级与资产' }}</view>
        </view>
        <button class="button-primary profile-hero__button" @tap="authStore.isLoggedIn ? refreshAssets() : openLogin()">
          {{ authStore.isLoggedIn ? (loading ? '刷新中' : '刷新资产') : '立即登录' }}
        </button>
      </view>

      <view class="profile-hero__stats">
        <view class="profile-hero__stat" @tap="navigateTo(USER_APP_ROUTES.meCoupons)">
          <view class="profile-hero__stat-value">{{ summary.couponCount }}</view>
          <view class="profile-hero__stat-label">卡券</view>
        </view>
        <view class="profile-hero__stat" @tap="navigateTo(USER_APP_ROUTES.meMemberCards)">
          <view class="profile-hero__stat-value">{{ summary.memberCardCount }}</view>
          <view class="profile-hero__stat-label">卡包</view>
        </view>
        <view class="profile-hero__stat" @tap="navigateTo(USER_APP_ROUTES.mePointsFlows)">
          <view class="profile-hero__stat-value">{{ summary.points }}</view>
          <view class="profile-hero__stat-label">积分</view>
        </view>
      </view>
    </view>

    <view v-if="apiFailed" class="asset-warning">部分资产接口暂时不可用，当前已回退到缓存资料或默认数据。</view>

    <view class="member-card">
      <view class="member-card__bg" />
      <view class="member-card__body">
        <view class="member-card__title">{{ authStore.isLoggedIn ? summary.levelName : '注册会员 · 初遇' }}</view>
        <view class="member-card__desc">账户余额 {{ summary.balanceText }} · 未读消息 {{ unreadCount }} 条</view>
        <view class="member-card__link" @tap="navigateTo(USER_APP_ROUTES.meProfile)">账户设置</view>
      </view>
    </view>

    <view class="asset-grid">
      <MemberAssetPanel title="储值余额" :value="summary.balanceText" subtitle="可用于消费抵扣" accent="#ff9800" @tap="navigateTo(USER_APP_ROUTES.meWalletFlows)" />
      <MemberAssetPanel title="积分中心" :value="String(summary.points)" subtitle="签到、消费可累计积分" accent="#ef5a36" @tap="navigateTo(USER_APP_ROUTES.mePointsFlows)" />
    </view>

    <PageSectionCard title="我的工具" description="快捷进入高频功能。">
      <QuickActionGrid :items="toolEntries" :columns="4" compact @select="handleToolSelect" />
    </PageSectionCard>

    <PageSectionCard title="卡券与资产" description="统一查看卡券、卡包、储值余额和积分。">
      <view class="action-grid">
        <view v-for="item in assetRoutes" :key="item.key" class="action-card" @tap="openRoute(item)">
          <view class="action-card__title">{{ item.title }}</view>
          <view class="action-card__desc">{{ item.description }}</view>
        </view>
      </view>
    </PageSectionCard>

    <PageSectionCard title="更多服务" description="订单、资料、充值、消息、帮助与访客分享入口。">
      <view class="service-list">
        <view v-for="item in serviceRoutes" :key="item.key" class="service-row" @tap="openRoute(item)">
          <view>
            <view class="service-row__title">{{ item.title }}</view>
            <view class="service-row__desc">{{ item.description }}</view>
          </view>
          <view class="service-row__arrow">进入</view>
        </view>
      </view>
    </PageSectionCard>
  </AppPageShell>
</template>

<style scoped lang="scss">
.profile-hero {
  display: flex;
  flex-direction: column;
  gap: 24rpx;
  padding: 30rpx 28rpx;
  border-radius: 32rpx;
  background: linear-gradient(135deg, #f8e7da 0%, #fff8f3 100%);
}

.profile-hero__top {
  display: flex;
  align-items: center;
  gap: 20rpx;
}

.profile-hero__avatar {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 104rpx;
  height: 104rpx;
  overflow: hidden;
  border-radius: 50%;
  background: #231815;
  color: #ffffff;
  font-size: 40rpx;
  font-weight: 900;
}

.profile-hero__avatar-image {
  width: 100%;
  height: 100%;
}

.profile-hero__main {
  display: flex;
  flex: 1;
  min-width: 0;
  flex-direction: column;
  gap: 10rpx;
}

.profile-hero__name {
  color: #231815;
  font-size: 36rpx;
  font-weight: 900;
}

.profile-hero__level {
  color: #8b8079;
  font-size: 24rpx;
}

.profile-hero__button {
  flex-shrink: 0;
  min-width: 176rpx;
  min-height: 78rpx;
  padding: 0 24rpx;
  border-radius: 999rpx;
  font-size: 26rpx;
  font-weight: 800;
}

.profile-hero__stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14rpx;
}

.profile-hero__stat {
  min-height: 118rpx;
  padding: 20rpx 12rpx;
  border-radius: 22rpx;
  background: rgba(255, 255, 255, 0.72);
  text-align: center;
}

.profile-hero__stat-value {
  color: #231815;
  font-size: 36rpx;
  font-weight: 900;
}

.profile-hero__stat-label {
  margin-top: 10rpx;
  color: #8b8079;
  font-size: 22rpx;
}

.asset-warning {
  margin-top: 18rpx;
  padding: 18rpx 22rpx;
  border-radius: 20rpx;
  background: #fff7ed;
  color: #c2410c;
  font-size: 24rpx;
  line-height: 1.5;
}

.member-card {
  position: relative;
  overflow: hidden;
  min-height: 220rpx;
  margin-top: 20rpx;
  border-radius: 28rpx;
  background: #3a3f4b;
}

.member-card__bg {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  opacity: 0.88;
  background:
    radial-gradient(circle at 18% 22%, rgba(255, 255, 255, 0.18) 0, rgba(255, 255, 255, 0.18) 18rpx, transparent 20rpx),
    radial-gradient(circle at 82% 24%, rgba(245, 212, 176, 0.14) 0, rgba(245, 212, 176, 0.14) 34rpx, transparent 36rpx),
    linear-gradient(135deg, rgba(245, 212, 176, 0.18) 0%, rgba(58, 63, 75, 0) 42%),
    linear-gradient(160deg, #2f3543 0%, #3a3f4b 48%, #1f232d 100%);
}

.member-card__body {
  position: relative;
  z-index: 1;
  display: flex;
  flex-direction: column;
  gap: 16rpx;
  padding: 34rpx 30rpx;
}

.member-card__title {
  color: #f5d4b0;
  font-size: 38rpx;
  font-weight: 900;
}

.member-card__desc {
  color: rgba(245, 212, 176, 0.92);
  font-size: 24rpx;
  line-height: 1.6;
}

.member-card__link {
  width: fit-content;
  min-height: 52rpx;
  padding: 0 20rpx;
  border-radius: 999rpx;
  background: rgba(255, 255, 255, 0.12);
  color: #f5d4b0;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 22rpx;
  font-weight: 700;
}

.asset-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
  margin-top: 20rpx;
}

.action-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.action-card {
  display: flex;
  flex-direction: column;
  gap: 10rpx;
  min-height: 160rpx;
  padding: 22rpx;
  border: 1rpx solid #f1ebe2;
  border-radius: 22rpx;
  background: #fff9f4;
}

.action-card__title {
  color: #231815;
  font-size: 28rpx;
  font-weight: 800;
}

.action-card__desc {
  color: #8b8079;
  font-size: 24rpx;
  line-height: 1.55;
}

.service-list {
  display: flex;
  flex-direction: column;
  gap: 14rpx;
}

.service-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18rpx;
  min-height: 112rpx;
  padding: 20rpx 22rpx;
  border-radius: 22rpx;
  background: #fff9f4;
  border: 1rpx solid #f1ebe2;
}

.service-row__title {
  color: #231815;
  font-size: 28rpx;
  font-weight: 800;
}

.service-row__desc {
  margin-top: 8rpx;
  color: #8b8079;
  font-size: 23rpx;
  line-height: 1.45;
}

.service-row__arrow {
  flex-shrink: 0;
  color: #d65a1f;
  font-size: 24rpx;
  font-weight: 700;
}
</style>
