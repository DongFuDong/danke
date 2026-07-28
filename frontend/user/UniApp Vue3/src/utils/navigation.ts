type NavigateRuntime = {
  navigateTo?: (options: NavigationOptions) => void;
  redirectTo?: (options: NavigationOptions) => void;
  switchTab?: (options: NavigationOptions) => void;
  reLaunch?: (options: NavigationOptions) => void;
  navigateBack?: (options?: NavigationBackOptions) => void;
  showToast?: (options: { title: string; icon?: 'none' | 'success' | 'error' }) => void;
  showModal?: (options: {
    title: string;
    content: string;
    showCancel?: boolean;
    confirmText?: string;
    cancelText?: string;
    success?: (result: { confirm: boolean; cancel: boolean }) => void;
  }) => void;
  setClipboardData?: (options: { data: string; success?: () => void; fail?: () => void }) => void;
};

type NavigationResult = {
  errMsg?: string;
};

type NavigationOptions = {
  url: string;
  success?: (result?: NavigationResult) => void;
  fail?: (result?: NavigationResult) => void;
  complete?: (result?: NavigationResult) => void;
};

type NavigationBackOptions = {
  delta?: number;
  success?: (result?: NavigationResult) => void;
  fail?: (result?: NavigationResult) => void;
  complete?: (result?: NavigationResult) => void;
};

function getRuntime(): NavigateRuntime | undefined {
  const runtime = globalThis as {
    uni?: NavigateRuntime;
    wx?: {
      navigateTo?: (options: NavigationOptions) => void;
      redirectTo?: (options: NavigationOptions) => void;
      switchTab?: (options: NavigationOptions) => void;
      reLaunch?: (options: NavigationOptions) => void;
      navigateBack?: (options?: NavigationBackOptions) => void;
      showToast?: (options: { title: string; icon?: 'none' | 'success' | 'error' }) => void;
      showModal?: (options: {
        title: string;
        content: string;
        showCancel?: boolean;
        confirmText?: string;
        cancelText?: string;
        success?: (result: { confirm: boolean; cancel: boolean }) => void;
      }) => void;
      setClipboardData?: (options: { data: string; success?: () => void; fail?: () => void }) => void;
    };
  };

  if (runtime.uni) {
    return runtime.uni;
  }

  if (runtime.wx) {
    return {
      navigateTo: runtime.wx.navigateTo,
      redirectTo: runtime.wx.redirectTo,
      switchTab: runtime.wx.switchTab,
      reLaunch: runtime.wx.reLaunch,
      navigateBack: runtime.wx.navigateBack,
      showToast: runtime.wx.showToast,
      showModal: runtime.wx.showModal,
      setClipboardData: runtime.wx.setClipboardData,
    };
  }

  return undefined;
}

const TAB_BAR_ROUTES = new Set([
  '/pages/home/index',
  '/pages/me/coupons',
  '/pages/order/index',
  '/pages/me/index',
]);

const NAVIGATION_THROTTLE_MS = 420;

let lastNavigationKey = '';
let lastNavigationAt = 0;

function normalizeRoute(url: string): string {
  return url.split('?')[0] || url;
}

function stripQuery(url: string): string {
  return normalizeRoute(url);
}

function shouldIgnoreDuplicatedNavigation(action: string, url: string): boolean {
  const now = Date.now();
  const key = `${action}:${url}`;

  if (key === lastNavigationKey && now - lastNavigationAt < NAVIGATION_THROTTLE_MS) {
    return true;
  }

  lastNavigationKey = key;
  lastNavigationAt = now;
  return false;
}

function reportNavigationFail(action: string, url: string, result?: NavigationResult): void {
  const message = result?.errMsg || 'unknown navigation error';
  console.warn(`[user-navigation] ${action} failed: ${url}; ${message}`);
}

export function navigateTo(url: string): void {
  const runtime = getRuntime();

  if (!runtime) {
    return;
  }

  if (TAB_BAR_ROUTES.has(normalizeRoute(url))) {
    switchTab(url);
    return;
  }

  if (shouldIgnoreDuplicatedNavigation('navigateTo', url)) {
    return;
  }

  runtime.navigateTo?.({
    url,
    fail: (result) => reportNavigationFail('navigateTo', url, result),
  });
}

export function redirectTo(url: string): void {
  if (TAB_BAR_ROUTES.has(normalizeRoute(url))) {
    switchTab(url);
    return;
  }

  if (shouldIgnoreDuplicatedNavigation('redirectTo', url)) {
    return;
  }

  getRuntime()?.redirectTo?.({
    url,
    fail: (result) => reportNavigationFail('redirectTo', url, result),
  });
}

export function switchTab(url: string): void {
  const tabUrl = stripQuery(url);

  if (shouldIgnoreDuplicatedNavigation('switchTab', tabUrl)) {
    return;
  }

  getRuntime()?.switchTab?.({
    url: tabUrl,
    fail: (result) => reportNavigationFail('switchTab', tabUrl, result),
  });
}

export function relaunch(url: string): void {
  const route = TAB_BAR_ROUTES.has(normalizeRoute(url)) ? stripQuery(url) : url;

  if (shouldIgnoreDuplicatedNavigation('reLaunch', route)) {
    return;
  }

  getRuntime()?.reLaunch?.({
    url: route,
    fail: (result) => reportNavigationFail('reLaunch', route, result),
  });
}

export function navigateBack(delta = 1): void {
  const runtime = getRuntime();

  if (shouldIgnoreDuplicatedNavigation('navigateBack', String(delta))) {
    return;
  }

  if (runtime?.navigateBack) {
    runtime.navigateBack({
      delta,
      fail: (result) => {
        reportNavigationFail('navigateBack', String(delta), result);
        relaunch('/pages/home/index');
      },
    });
    return;
  }

  relaunch('/pages/home/index');
}

export function showToast(title: string, icon: 'none' | 'success' | 'error' = 'none'): void {
  getRuntime()?.showToast?.({ title, icon });
}

export function showModal(options: {
  title: string;
  content: string;
  showCancel?: boolean;
  confirmText?: string;
  cancelText?: string;
}): Promise<boolean> {
  const runtime = getRuntime();

  if (!runtime?.showModal) {
    return Promise.resolve(false);
  }

  return new Promise((resolve) => {
    runtime.showModal?.({
      ...options,
      success: (result) => resolve(Boolean(result.confirm)),
    });
  });
}

export function copyText(data: string): Promise<boolean> {
  const runtime = getRuntime();

  if (runtime?.setClipboardData) {
    return new Promise((resolve) => {
      runtime.setClipboardData?.({
        data,
        success: () => resolve(true),
        fail: () => resolve(false),
      });
    });
  }

  if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
    return navigator.clipboard.writeText(data).then(() => true).catch(() => false);
  }

  return Promise.resolve(false);
}

export function openFallbackUrl(url: string): void {
  if (!url) {
    return;
  }

  if (/^https?:\/\//i.test(url) && typeof globalThis.location !== 'undefined') {
    globalThis.location.href = url;
    return;
  }

  relaunch(url);
}
