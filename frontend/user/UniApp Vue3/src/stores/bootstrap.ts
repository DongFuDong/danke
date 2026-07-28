import type { Pinia } from 'pinia';
import {
  configureUserApiHooks,
  configureUserApiRuntime,
  getApiErrorMessage,
  type ApiError,
} from '@/api';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { applyGrayGuard } from '@/utils/grayRelease';
import { loadRuntimeConfig, readRuntimeConfig } from '@/utils/runtimeConfig';
import { relaunch, showToast } from '@/utils/navigation';
import { useAuthStore } from './auth';
import { useBookingDraftStore } from './bookingDraft';
import { useLocationStore } from './location';
import { useMemberAssetStore } from './memberAsset';
import { useOrderQueryStore } from './orderQuery';
import { usePaymentDraftStore } from './paymentDraft';
import { useStoreContextStore } from './storeContext';

function readDebugFlag(): boolean {
  return __USER_API_DEBUG__ === true;
}

export async function bootstrapUserApp(pinia: Pinia): Promise<void> {
  const authStore = useAuthStore(pinia);
  const locationStore = useLocationStore(pinia);
  const storeContextStore = useStoreContextStore(pinia);
  const bookingDraftStore = useBookingDraftStore(pinia);
  const paymentDraftStore = usePaymentDraftStore(pinia);
  const orderQueryStore = useOrderQueryStore(pinia);
  const memberAssetStore = useMemberAssetStore(pinia);

  authStore.hydrate();
  locationStore.hydrate();
  storeContextStore.hydrate();
  bookingDraftStore.hydrate();
  paymentDraftStore.hydrate();
  orderQueryStore.hydrate();
  memberAssetStore.applyProfile(authStore.profile);

  if (!storeContextStore.currentCityName && locationStore.cityName) {
    storeContextStore.setCurrentCity({
      cityCode: locationStore.cityCode,
      cityName: locationStore.cityName,
    });
  }

  await loadRuntimeConfig();
  const runtimeConfig = readRuntimeConfig();

  configureUserApiRuntime({
    baseURL: __USER_API_BASE_URL__,
    debug: readDebugFlag(),
  });

  configureUserApiHooks({
    onTokenExpired: () => {
      authStore.logout();
      showToast('登录已失效，请重新登录。');
      relaunch(__USER_LOGIN_ROUTE__ || USER_APP_ROUTES.login);
    },
    onRequiresBindMobile: () => {
      authStore.requiresBindMobile = true;
      showToast('请先绑定手机号。');
      relaunch(__USER_BIND_MOBILE_ROUTE__ || USER_APP_ROUTES.bindMobile);
    },
    onLoginFailure: (error: ApiError) => {
      showToast(getApiErrorMessage(error, '登录失败'));
    },
    onStoreClosed: () => {
      showToast('当前门店暂不可用。');
    },
    onRoomUnavailable: () => {
      showToast('当前房间暂不可预约。');
    },
    onPriceRuleMissing: () => {
      showToast('价格规则尚未配置。');
    },
    onNetworkError: (error: ApiError) => {
      showToast(getApiErrorMessage(error, '网络异常，请稍后重试。'));
    },
  });

  if (runtimeConfig.grayRelease.enabled) {
    void applyGrayGuard();
  }
}
