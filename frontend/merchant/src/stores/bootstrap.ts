import type { Pinia } from 'pinia';
import { configureMerchantApiHooks, configureMerchantApiRuntime, getApiErrorMessage, type ApiError } from '@/api';
import { canUseMerchantAuthMock } from '@/utils/merchantEnv';
import { createMockMerchantContext } from '@/utils/merchantMocks';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { relaunch, showToast } from '@/utils/navigation';
import { useMerchantSessionStore } from './merchantSession';
import { useMerchantStoreContextStore } from './storeContext';

function syncStoreContext(pinia: Pinia): void {
  const sessionStore = useMerchantSessionStore(pinia);
  const storeContextStore = useMerchantStoreContextStore(pinia);

  storeContextStore.setVisibleStores(sessionStore.visibleStores);
  storeContextStore.setCurrentStore(sessionStore.currentStore);
}

export async function bootstrapMerchantApp(pinia: Pinia): Promise<void> {
  const sessionStore = useMerchantSessionStore(pinia);
  const storeContextStore = useMerchantStoreContextStore(pinia);

  sessionStore.hydrate();
  storeContextStore.hydrate();

  if (sessionStore.visibleStores.length > 0) {
    storeContextStore.setVisibleStores(sessionStore.visibleStores);
  }

  if (sessionStore.currentStore) {
    storeContextStore.setCurrentStore(sessionStore.currentStore);
  }

  configureMerchantApiRuntime({
    baseURL: __MERCHANT_API_BASE_URL__,
    debug: __MERCHANT_API_DEBUG__ === true,
  });

  configureMerchantApiHooks({
    onTokenExpired: () => {
      sessionStore.logout();
      storeContextStore.clear();
      showToast('登录已失效，请重新登录');
      relaunch(MERCHANT_APP_ROUTES.login);
    },
    onStoreClosed: () => {
      showToast('当前门店暂不可用');
    },
    onRoomUnavailable: () => {
      showToast('当前房间暂不可操作');
    },
    onPriceRuleMissing: () => {
      showToast('当前门店尚未配置价格规则');
    },
  });

  if (!sessionStore.isLoggedIn) {
    return;
  }

  try {
    await sessionStore.refreshContext();
    syncStoreContext(pinia);
  } catch (error) {
    if (canUseMerchantAuthMock() && sessionStore.session?.token === 'mock-merchant-token') {
      sessionStore.applyContext(createMockMerchantContext(sessionStore.session.accountName || 'demo'));
      syncStoreContext(pinia);
      return;
    }

    const apiError = error as ApiError;
    showToast(getApiErrorMessage(apiError, '商户上下文刷新失败'));
  }
}
