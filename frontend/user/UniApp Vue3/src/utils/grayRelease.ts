import { pinia, useAuthStore } from '@/stores';
import { showModal, showToast, openFallbackUrl } from './navigation';
import { readRuntimeConfig } from './runtimeConfig';

function includesValue(list: string[], value: string): boolean {
  return value !== '' && list.includes(value);
}

export function isGrayUserAllowed(): boolean {
  const config = readRuntimeConfig();

  if (!config.grayRelease.enabled) {
    return true;
  }

  const authStore = useAuthStore(pinia);
  const userId = String(authStore.profile?.id ?? '');
  const mobile = String(authStore.profile?.mobile ?? '');

  if (!authStore.isLoggedIn) {
    return config.grayRelease.allowGuests;
  }

  return includesValue(config.grayRelease.whitelistUserIds, userId)
    || includesValue(config.grayRelease.whitelistMobiles, mobile);
}

export async function applyGrayGuard(): Promise<boolean> {
  const config = readRuntimeConfig();

  if (!config.grayRelease.enabled) {
    return true;
  }

  if (isGrayUserAllowed()) {
    return true;
  }

  if (!config.grayRelease.fallbackUrl) {
    showToast('当前账号暂未开通新版本，请使用旧版本入口。');
    return false;
  }

  const confirmed = await showModal({
    title: '灰度访问提示',
    content: config.grayRelease.compatNotice,
    showCancel: false,
    confirmText: '前往旧版',
  });

  if (confirmed) {
    openFallbackUrl(config.grayRelease.fallbackUrl);
  }

  return false;
}
