<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { onShow } from '@dcloudio/uni-app';
import { ApiError, authApi, getApiErrorMessage, type MerchantContextResource } from '@/api';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import { useMerchantSessionStore, useMerchantStoreContextStore } from '@/stores';
import { canUseMerchantAuthMock } from '@/utils/merchantEnv';
import { createMockMerchantContext } from '@/utils/merchantMocks';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { showToast, switchTab } from '@/utils/navigation';

const sessionStore = useMerchantSessionStore();
const storeContextStore = useMerchantStoreContextStore();

const form = reactive({
  account: 'test_owner_17',
  password: 'Test@123456',
});

const submitting = ref(false);
const passwordVisible = ref(false);
const keepLoggedIn = ref(true);
const errorMessage = ref('');
const networkHint = ref('');

const canSubmit = computed(() => Boolean(form.account.trim() && form.password.trim() && !submitting.value));

const currentStoreName = computed(() => (
  sessionStore.currentStore?.storeName ||
  sessionStore.currentStore?.store_name ||
  '未选择门店'
));

const currentRoleLabel = computed(() => {
  const role = sessionStore.currentRole;
  const labels: Record<string, string> = {
    franchisee: '店主 / 加盟商',
    manager: '店长',
    staff: '员工',
    cleaner: '保洁',
  };

  return labels[role] || '商户';
});

const statusText = computed(() =>
  sessionStore.isLoggedIn
    ? `当前已登录：${sessionStore.session?.accountName || currentRoleLabel.value}，当前门店：${currentStoreName.value}`
    : '请输入商户账号和密码，登录后进入工作台处理门店运营。',
);

const helperText = computed(() =>
  canUseMerchantAuthMock()
    ? '联调环境可使用测试账号：test_owner_17 / test_manager_17 / test_cleaner_17，密码统一为 Test@123456。'
    : '请使用已经开通的商户账号登录。',
);

function syncContext(context: MerchantContextResource): void {
  sessionStore.applyContext(context);
  storeContextStore.setVisibleStores(sessionStore.visibleStores);
  storeContextStore.setCurrentStore(sessionStore.currentStore);
}

function resetFeedback(): void {
  errorMessage.value = '';
  networkHint.value = '';
}

function shouldFallbackToLegacy(error: unknown): boolean {
  if (!(error instanceof ApiError)) {
    return false;
  }

  return error.kind === 'HTTP' && [404, 405, 500].includes(error.status || 0);
}

function setLoginError(error: unknown, fallback = '登录失败，请检查账号或密码。'): void {
  errorMessage.value = getApiErrorMessage(error, fallback);

  if (error instanceof ApiError && error.kind === 'NETWORK') {
    networkHint.value = '当前网络不稳定或服务暂时不可用，请稍后重试。';
  }
}

async function refreshContext(): Promise<void> {
  const context = await sessionStore.refreshContext();
  syncContext(context);
}

async function enterHome(): Promise<void> {
  switchTab(MERCHANT_APP_ROUTES.home);
}

async function handleLogin(): Promise<void> {
  resetFeedback();

  if (!form.account.trim()) {
    errorMessage.value = '请输入账号。';
    return;
  }

  if (!form.password.trim()) {
    errorMessage.value = '请输入密码。';
    return;
  }

  submitting.value = true;

  try {
    const context = await authApi.login({
      account: form.account.trim(),
      password: form.password,
    });
    syncContext(context);
    showToast('登录成功');
    await enterHome();
    return;
  } catch (error) {
    if (!shouldFallbackToLegacy(error)) {
      setLoginError(error);
      return;
    }
  } finally {
    submitting.value = false;
  }

  submitting.value = true;

  try {
    await authApi.loginLegacy({
      name: form.account.trim(),
      password: form.password,
    });
    await refreshContext();
    showToast('已通过兼容模式登录系统');
    await enterHome();
  } catch (legacyError) {
    if (!canUseMerchantAuthMock()) {
      setLoginError(legacyError);
      return;
    }

    const mockContext = createMockMerchantContext(form.account.trim());
    syncContext(mockContext);
    showToast('联调 mock 登录成功');
    await enterHome();
  } finally {
    submitting.value = false;
  }
}

async function handleRefresh(): Promise<void> {
  resetFeedback();

  if (!sessionStore.isLoggedIn) {
    errorMessage.value = '当前未登录，请先输入账号密码。';
    return;
  }

  try {
    await refreshContext();
    showToast('登录上下文已刷新');
  } catch (error) {
    setLoginError(error, '登录上下文刷新失败，请重新登录。');
  }
}

function fillDemoAccount(account: string): void {
  form.account = account;
  form.password = 'Test@123456';
  resetFeedback();
}

function handleExperience(): void {
  if (sessionStore.isLoggedIn) {
    void enterHome();
    return;
  }

  fillDemoAccount('test_manager_17');
  showToast('已填入体验账号');
}

onShow(() => {
  if (sessionStore.isLoggedIn && storeContextStore.visibleStores.length === 0 && sessionStore.visibleStores.length > 0) {
    storeContextStore.setVisibleStores(sessionStore.visibleStores);
    storeContextStore.setCurrentStore(sessionStore.currentStore);
  }
});
</script>

<template>
  <MerchantPageShell title="登录" subtitle="商户端" variant="auth">
    <view class="login-card">
      <view class="brand-hero page-panel">
        <image
          class="brand-hero__logo"
          src="https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/logo.png"
          mode="aspectFit"
        />
        <view class="brand-hero__text">
          <text class="brand-hero__title">超级蛋壳商户端</text>
          <text class="brand-hero__desc">参考旧项目风格，统一承接门店运营、房态处理、订单管理和设备控制。</text>
        </view>
      </view>

      <view class="login-form-card page-panel">
        <view class="login-card__header">
          <text class="login-card__title">商户登录</text>
          <text class="login-card__eyebrow">门店运营、房态处理、订单管理统一入口</text>
        </view>

        <view class="status-box" :class="{ 'status-box--active': sessionStore.isLoggedIn }">
          <text class="status-box__title">{{ sessionStore.isLoggedIn ? '已检测到登录状态' : '欢迎回来' }}</text>
          <text class="status-box__desc">{{ statusText }}</text>
        </view>

        <view v-if="errorMessage || networkHint" class="error-box">
          <text class="error-box__title">{{ networkHint ? '网络提示' : '登录失败' }}</text>
          <text class="error-box__desc">{{ networkHint || errorMessage }}</text>
          <text v-if="networkHint && errorMessage" class="error-box__detail">{{ errorMessage }}</text>
        </view>

        <view class="login-form">
          <view class="login-field">
            <text class="login-field__label">账号：</text>
            <input
              v-model="form.account"
              class="text-input login-field__input"
              maxlength="64"
              placeholder="请输入账号"
              @input="resetFeedback"
              @confirm="handleLogin"
            />
          </view>

          <view class="login-field">
            <text class="login-field__label">密码：</text>
            <view class="password-row">
              <input
                v-model="form.password"
                class="password-row__input"
                :password="!passwordVisible"
                maxlength="64"
                placeholder="请输入密码"
                @input="resetFeedback"
                @confirm="handleLogin"
              />
              <button class="password-row__toggle" @tap="passwordVisible = !passwordVisible">
                {{ passwordVisible ? '隐藏' : '显示' }}
              </button>
            </view>
          </view>
        </view>

        <view class="login-form__assist">
          <view class="remember-row" @tap="keepLoggedIn = !keepLoggedIn">
            <view class="remember-row__check" :class="{ 'remember-row__check--active': keepLoggedIn }"></view>
            <text class="remember-row__text">保持登录</text>
          </view>
          <text class="forgot-link">忘记密码？</text>
        </view>

        <button class="primary-btn login-submit" :disabled="!canSubmit" :class="{ 'login-submit--disabled': !canSubmit }" @tap="handleLogin">
          {{ submitting ? '登录中...' : '登录' }}
        </button>

        <button class="text-btn login-experience" @tap="handleExperience">去体验</button>
      </view>

      <view class="login-card__bottom">
        <view class="demo-box">
          <text class="demo-box__title">本地联调账号</text>
          <text class="demo-box__desc">{{ helperText }}</text>
          <view class="demo-box__accounts">
            <button class="demo-account" @tap="fillDemoAccount('test_owner_17')">店主</button>
            <button class="demo-account" @tap="fillDemoAccount('test_manager_17')">店长</button>
            <button class="demo-account" @tap="fillDemoAccount('test_cleaner_17')">保洁</button>
          </view>
        </view>

        <button v-if="sessionStore.isLoggedIn" class="ghost-btn login-card__refresh" @tap="handleRefresh">刷新登录态</button>
      </view>
    </view>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.login-card {
  display: flex;
  flex-direction: column;
  gap: 24rpx;
}

.brand-hero {
  display: flex;
  align-items: center;
  gap: 22rpx;
  padding: 24rpx 26rpx;
  background: linear-gradient(180deg, rgba(255, 250, 244, 0.98) 0%, rgba(255, 255, 255, 0.98) 100%);
}

.brand-hero__logo {
  width: 128rpx;
  height: 128rpx;
  flex-shrink: 0;
}

.brand-hero__text {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 10rpx;
}

.brand-hero__title {
  font-size: 34rpx;
  font-weight: 800;
  color: var(--merchant-text-strong);
}

.brand-hero__desc {
  font-size: 22rpx;
  line-height: 1.6;
  color: var(--merchant-muted);
}

.login-form-card {
  padding: 34rpx 28rpx 30rpx;
  border-radius: 34rpx;
}

.login-card__header {
  display: flex;
  flex-direction: column;
  gap: 10rpx;
  margin-bottom: 18rpx;
}

.login-card__eyebrow,
.login-card__title {
  display: block;
}

.login-card__title {
  font-size: 64rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
  text-align: center;
}

.login-card__eyebrow {
  font-size: 24rpx;
  color: var(--merchant-muted);
  text-align: center;
  line-height: 1.6;
}

.status-box,
.error-box,
.demo-box {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  padding: 20rpx;
  border-radius: 24rpx;
}

.status-box {
  background: rgba(255, 249, 244, 0.92);
  border: 1rpx solid var(--merchant-line);
}

.status-box--active {
  background: var(--merchant-success-soft);
  border-color: rgba(34, 197, 94, 0.26);
}

.status-box__title,
.error-box__title,
.demo-box__title {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.status-box__desc,
.error-box__desc,
.error-box__detail,
.demo-box__desc {
  font-size: 24rpx;
  line-height: 1.6;
  color: var(--merchant-muted);
}

.error-box {
  background: var(--merchant-danger-soft);
  border: 1rpx solid rgba(240, 93, 94, 0.24);
}

.error-box__title,
.error-box__desc {
  color: var(--merchant-danger);
}

.login-form {
  display: flex;
  flex-direction: column;
  gap: 26rpx;
  margin-top: 16rpx;
}

.login-field {
  display: flex;
  flex-direction: column;
  gap: 14rpx;
}

.login-field__label {
  font-size: 32rpx;
  font-weight: 700;
  color: #5a5a5a;
}

.login-field__input {
  background: rgba(255, 255, 255, 0.92);
  min-height: 96rpx;
  font-size: 30rpx;
}

.password-row {
  display: flex;
  align-items: center;
  min-height: 96rpx;
  padding: 0 10rpx 0 24rpx;
  border: 1rpx solid var(--merchant-line);
  border-radius: 22rpx;
  background: rgba(255, 255, 255, 0.92);
}

.password-row__input {
  flex: 1;
  min-width: 0;
  height: 96rpx;
  font-size: 30rpx;
  color: var(--merchant-text-strong);
}

.password-row__toggle {
  flex-shrink: 0;
  min-width: 104rpx;
  min-height: 60rpx;
  margin-left: 12rpx;
  padding: 0 18rpx;
  border: none;
  border-radius: 999rpx;
  background: #f8f1eb;
  color: var(--merchant-muted);
  font-size: 24rpx;
  font-weight: 700;
  line-height: 60rpx;
}

.login-form__assist {
  margin-top: 8rpx;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.remember-row {
  display: inline-flex;
  align-items: center;
  gap: 12rpx;
}

.remember-row__check {
  width: 28rpx;
  height: 28rpx;
  border-radius: 50%;
  border: 2rpx solid #dfc7b5;
  background: #fff;
}

.remember-row__check--active {
  background: var(--merchant-primary);
  border-color: var(--merchant-primary);
  box-shadow: inset 0 0 0 6rpx #fff;
}

.remember-row__text,
.forgot-link {
  font-size: 26rpx;
  color: var(--merchant-primary);
}

.login-submit {
  width: 100%;
  margin-top: 30rpx;
}

.login-submit--disabled {
  opacity: 0.5;
  box-shadow: none;
}

.login-experience {
  margin-top: 22rpx;
}

.login-card__bottom {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
}

.demo-box {
  background: var(--merchant-panel-soft);
  border: 1rpx solid var(--merchant-border);
}

.demo-box__accounts {
  display: flex;
  flex-wrap: wrap;
  gap: 12rpx;
  margin-top: 6rpx;
}

.demo-account {
  min-width: 120rpx;
  min-height: 56rpx;
  padding: 0 20rpx;
  border: 1rpx solid var(--merchant-border);
  border-radius: 999rpx;
  background: #fff;
  color: var(--merchant-text-strong);
  font-size: 24rpx;
  font-weight: 700;
  line-height: 56rpx;
}

.login-card__refresh {
  width: 100%;
}
</style>
