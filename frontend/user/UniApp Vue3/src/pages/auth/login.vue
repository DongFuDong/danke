<script setup lang="ts">
import { computed, ref } from 'vue';
import AppPageShell from '@/components/app/AppPageShell.vue';
import { useAuthStore } from '@/stores';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateBack, relaunch, showToast } from '@/utils/navigation';

const authStore = useAuthStore();
const loading = ref(false);
const mode = ref<'login' | 'bind-mobile'>('login');

const pageTitle = computed(() => (mode.value === 'bind-mobile' ? '绑定手机号' : '登录授权'));
const pageSubtitle = computed(() => (
  mode.value === 'bind-mobile'
    ? '完成手机号绑定后即可查看订单、卡券和会员资产。'
    : '登录后可以预约房间、查看订单和使用会员权益。'
));

function getRuntimeLoginCode(): Promise<string> {
  const runtime = globalThis as {
    uni?: {
      login?: (options: {
        provider?: string;
        success?: (result: { code?: string }) => void;
        fail?: () => void;
      }) => void;
    };
  };

  if (!runtime.uni?.login) {
    return Promise.resolve(`local-test-code-${Date.now()}`);
  }

  return new Promise((resolve) => {
    runtime.uni?.login?.({
      provider: 'weixin',
      success: (result) => resolve(result.code || `local-test-code-${Date.now()}`),
      fail: () => resolve(`local-test-code-${Date.now()}`),
    });
  });
}

async function handleLogin() {
  if (loading.value) {
    return;
  }

  loading.value = true;

  try {
    const code = await getRuntimeLoginCode();
    await authStore.login({
      code,
      nickname: '本地测试用户',
      avatar_url: '',
    });

    showToast('登录成功', 'success');

    if (authStore.requiresBindMobile) {
      mode.value = 'bind-mobile';
      showToast('请继续绑定手机号');
      return;
    }

    relaunch(USER_APP_ROUTES.home);
  } catch (error) {
    const message = error instanceof Error ? error.message : '登录失败，请稍后重试';
    showToast(message, 'none');
  } finally {
    loading.value = false;
  }
}

function backHome() {
  relaunch(USER_APP_ROUTES.home);
}

function backPrevious() {
  navigateBack();
}
</script>

<template>
  <AppPageShell :title="pageTitle" :subtitle="pageSubtitle" show-back>
    <view class="login-panel">
      <view class="brand-mark">蛋</view>
      <view class="brand-title">超级蛋壳</view>
      <view class="brand-desc">本地联调环境将使用模拟授权信息完成登录，不触发真实支付或真实设备控制。</view>

      <button class="primary-button" :disabled="loading" @tap="handleLogin">
        {{ loading ? '登录中...' : '微信授权登录' }}
      </button>

      <button class="ghost-button" :disabled="loading" @tap="backHome">先去首页看看</button>
    </view>

    <view class="debug-card">
      <view class="debug-card__title">本地测试说明</view>
      <view class="debug-card__line">接口环境：test</view>
      <view class="debug-card__line">支付方式：fake_payment</view>
      <view class="debug-card__line">设备控制：模拟指令和回执</view>
      <view class="debug-card__link" @tap="backPrevious">返回上一页</view>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.login-panel {
  display: flex;
  flex-direction: column;
  align-items: center;
  margin-top: 36rpx;
  padding: 48rpx 36rpx;
  border-radius: 28rpx;
  background: #fffaf5;
  box-shadow: 0 16rpx 44rpx rgba(79, 52, 38, 0.08);
}

.brand-mark {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 112rpx;
  height: 112rpx;
  border-radius: 32rpx;
  background: #221714;
  color: #fff;
  font-size: 56rpx;
  font-weight: 900;
}

.brand-title {
  margin-top: 28rpx;
  color: #211714;
  font-size: 42rpx;
  font-weight: 900;
}

.brand-desc {
  max-width: 560rpx;
  margin-top: 16rpx;
  color: #766b65;
  font-size: 26rpx;
  line-height: 1.7;
  text-align: center;
}

.primary-button,
.ghost-button {
  width: 100%;
  height: 88rpx;
  margin-top: 32rpx;
  border-radius: 18rpx;
  font-size: 30rpx;
  font-weight: 800;
  line-height: 88rpx;
}

.primary-button {
  background: #211714;
  color: #fff;
}

.primary-button[disabled],
.ghost-button[disabled] {
  opacity: 0.55;
}

.ghost-button {
  border: 2rpx solid #eaded5;
  background: #fff;
  color: #211714;
}

.debug-card {
  margin-top: 28rpx;
  padding: 30rpx;
  border-radius: 24rpx;
  background: #ffffff;
  color: #766b65;
  font-size: 24rpx;
  line-height: 1.7;
}

.debug-card__title {
  margin-bottom: 10rpx;
  color: #211714;
  font-size: 28rpx;
  font-weight: 900;
}

.debug-card__link {
  margin-top: 14rpx;
  color: #a45d31;
  font-weight: 800;
}
</style>
