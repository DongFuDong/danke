interface NavigationRuntime {
  navigateTo?: (options: { url: string }) => void;
  redirectTo?: (options: { url: string }) => void;
  switchTab?: (options: { url: string }) => void;
  reLaunch?: (options: { url: string }) => void;
  showToast?: (options: { title: string; icon?: string }) => void;
  navigateBack?: (options: { delta?: number }) => void;
  showModal?: (options: {
    title?: string;
    content: string;
    success?: (result: { confirm?: boolean; cancel?: boolean }) => void;
    fail?: () => void;
  }) => void;
}

export type RouteFallbackMode = 'redirect' | 'switchTab' | 'relaunch';

function getNavigationRuntime(): NavigationRuntime | undefined {
  const runtime = globalThis as {
    uni?: NavigationRuntime;
    wx?: {
      navigateTo?: (options: { url: string }) => void;
      redirectTo?: (options: { url: string }) => void;
      switchTab?: (options: { url: string }) => void;
      reLaunch?: (options: { url: string }) => void;
      showToast?: (options: { title: string; icon?: string }) => void;
      navigateBack?: (options: { delta?: number }) => void;
      showModal?: (options: {
        title?: string;
        content: string;
        success?: (result: { confirm?: boolean; cancel?: boolean }) => void;
        fail?: () => void;
      }) => void;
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
      showToast: runtime.wx.showToast,
      navigateBack: runtime.wx.navigateBack,
      showModal: runtime.wx.showModal,
    };
  }

  return undefined;
}

export function navigateTo(url: string): void {
  getNavigationRuntime()?.navigateTo?.({ url });
}

export function redirectTo(url: string): void {
  const runtime = getNavigationRuntime();

  if (runtime?.redirectTo) {
    runtime.redirectTo({ url });
    return;
  }

  runtime?.navigateTo?.({ url });
}

export function switchTab(url: string): void {
  getNavigationRuntime()?.switchTab?.({ url });
}

export function relaunch(url: string): void {
  getNavigationRuntime()?.reLaunch?.({ url });
}

export function showToast(title: string): void {
  getNavigationRuntime()?.showToast?.({
    title,
    icon: 'none',
  });
}

export function navigateBack(delta = 1): void {
  getNavigationRuntime()?.navigateBack?.({ delta });
}

function currentPageCount(): number {
  const runtime = globalThis as {
    getCurrentPages?: () => Array<unknown>;
  };

  return runtime.getCurrentPages?.().length || 0;
}

export function navigateBackOrTo(
  url: string,
  fallbackMode: RouteFallbackMode = 'redirect',
  delta = 1,
): void {
  if (currentPageCount() > delta) {
    navigateBack(delta);
    return;
  }

  if (fallbackMode === 'switchTab') {
    switchTab(url);
    return;
  }

  if (fallbackMode === 'relaunch') {
    relaunch(url);
    return;
  }

  redirectTo(url);
}

export function showConfirm(title: string, content: string): Promise<boolean> {
  const runtime = getNavigationRuntime();

  if (!runtime?.showModal) {
    return Promise.resolve(true);
  }

  return new Promise((resolve) => {
    runtime.showModal?.({
      title,
      content,
      success: (result) => resolve(Boolean(result.confirm)),
      fail: () => resolve(false),
    });
  });
}
