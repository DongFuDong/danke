import { createSSRApp, defineComponent, h, onBeforeUnmount, onMounted, ref } from 'vue';
import App from './App.vue';
import { readUserSession } from './src/api';
import { pinia } from './src/stores';
import { bootstrapUserApp } from './src/stores/bootstrap';
import './src/styles/index.scss';

// #ifdef H5
type UserH5Runtime = {
  navigateTo?: (options: { url: string }) => void;
  redirectTo?: (options: { url: string }) => void;
  reLaunch?: (options: { url: string }) => void;
  switchTab?: (options: { url: string }) => void;
  navigateBack?: (options: { delta?: number }) => void;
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

const userRuntime = globalThis as typeof globalThis & { uni?: UserH5Runtime };
const userTapBridgeKey = '__SUPEREGGSHELL_USER_H5_TAP_BRIDGE__';

type UserListenerBucket = {
  tap: Set<EventListenerOrEventListenerObject>;
  click: Set<EventListenerOrEventListenerObject>;
};

function installUserTapBridge() {
  if (typeof document === 'undefined' || typeof EventTarget === 'undefined') {
    return;
  }

  if ((userRuntime as Record<string, unknown>)[userTapBridgeKey]) {
    return;
  }

  const listenerRegistry = new WeakMap<EventTarget, UserListenerBucket>();
  const rawAddEventListener = EventTarget.prototype.addEventListener;
  const rawRemoveEventListener = EventTarget.prototype.removeEventListener;

  const ensureBucket = (target: EventTarget) => {
    let bucket = listenerRegistry.get(target);

    if (!bucket) {
      bucket = {
        tap: new Set(),
        click: new Set(),
      };
      listenerRegistry.set(target, bucket);
    }

    return bucket;
  };

  const collectEventPath = (start: EventTarget | null) => {
    const path: EventTarget[] = [];
    let cursor = start;

    while (cursor) {
      path.push(cursor);

      if (cursor instanceof Node) {
        cursor = cursor.parentNode;
        continue;
      }

      cursor = null;
    }

    path.push(document, globalThis);
    return path;
  };

  EventTarget.prototype.addEventListener = function patchedAddEventListener(
    type: string,
    listener: EventListenerOrEventListenerObject | null,
    options?: boolean | AddEventListenerOptions,
  ) {
    if (listener && (type === 'tap' || type === 'click')) {
      const bucket = ensureBucket(this);
      bucket[type].add(listener);
    }

    return rawAddEventListener.call(this, type, listener, options);
  };

  EventTarget.prototype.removeEventListener = function patchedRemoveEventListener(
    type: string,
    listener: EventListenerOrEventListenerObject | null,
    options?: boolean | EventListenerOptions,
  ) {
    if (listener && (type === 'tap' || type === 'click')) {
      listenerRegistry.get(this)?.[type].delete(listener);
    }

    return rawRemoveEventListener.call(this, type, listener, options);
  };

  document.addEventListener(
    'click',
    (event) => {
      const path = typeof event.composedPath === 'function'
        ? (event.composedPath() as EventTarget[])
        : collectEventPath(event.target);

      const hasTapOnlyListener = path.some((target) => {
        const bucket = listenerRegistry.get(target);
        return Boolean(bucket && bucket.tap.size > 0 && bucket.click.size === 0);
      });

      if (!hasTapOnlyListener || !(event.target instanceof EventTarget)) {
        return;
      }

      event.target.dispatchEvent(new Event('tap', { bubbles: true, cancelable: true }));
    },
    true,
  );

  (userRuntime as Record<string, unknown>)[userTapBridgeKey] = true;
}

installUserTapBridge();

const userPageModules = import.meta.glob('./src/pages/**/*.vue', { eager: true }) as Record<
  string,
  { default: unknown }
>;

const userPageMap = new Map<string, unknown>(
  Object.entries(userPageModules).map(([path, mod]) => {
    const route = path.replace(/^\.\/src/, '').replace(/\.vue$/, '');
    return [route, mod.default];
  }),
);

function normalizeUserRoute(pathname: string) {
  const clean = pathname.replace(/\/+$/, '') || '/';
  if (clean === '/') {
    return readUserSession().token ? '/pages/home/index' : '/pages/home/index';
  }
  return clean.startsWith('/pages/') ? clean : `/pages${clean}`;
}

const UserH5Root = defineComponent({
  name: 'UserH5Root',
  setup() {
    const currentPath = ref(normalizeUserRoute(globalThis.location?.pathname || '/'));
    const update = () => {
      currentPath.value = normalizeUserRoute(globalThis.location?.pathname || '/');
    };

    const nav = (target: string) => {
      if (globalThis.history) {
        globalThis.history.pushState({}, '', target);
        update();
      }
    };

    userRuntime.uni ||= {};
    userRuntime.uni.navigateTo = ({ url }: { url: string }) => nav(url);
    userRuntime.uni.redirectTo = ({ url }: { url: string }) => nav(url);
    userRuntime.uni.reLaunch = ({ url }: { url: string }) => nav(url);
    userRuntime.uni.switchTab = ({ url }: { url: string }) => nav(url);
    userRuntime.uni.navigateBack = ({ delta = 1 }: { delta?: number }) => {
      userRuntime.history?.go(-Math.max(delta, 1));
      update();
    };
    userRuntime.uni.showToast = ({ title }: { title: string; icon?: 'none' | 'success' | 'error' }) => {
      console.info(`[user-toast] ${title}`);
    };
    userRuntime.uni.showModal = ({
      title,
      content,
      success,
    }: {
      title: string;
      content: string;
      success?: (result: { confirm: boolean; cancel: boolean }) => void;
    }) => {
      console.info(`[user-modal] ${title}: ${content}`);
      success?.({ confirm: true, cancel: false });
    };
    userRuntime.uni.setClipboardData = ({
      data,
      success,
      fail,
    }: {
      data: string;
      success?: () => void;
      fail?: () => void;
    }) => {
      if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
        navigator.clipboard.writeText(data).then(() => success?.()).catch(() => fail?.());
        return;
      }
      fail?.();
    };

    onMounted(() => globalThis.addEventListener?.('popstate', update));
    onBeforeUnmount(() => globalThis.removeEventListener?.('popstate', update));

    return () => {
      const component = userPageMap.get(currentPath.value) || userPageMap.get('/pages/home/index');
      return component ? h(component as never) : h('view');
    };
  },
});
// #endif

function createRootComponent() {
  // #ifdef H5
  return UserH5Root;
  // #endif
  return App;
}

export function createApp() {
  const app = createSSRApp(createRootComponent());

  app.use(pinia);
  Promise.resolve().then(() => bootstrapUserApp(pinia));

  return {
    app,
    pinia,
  };
}

// #ifdef H5
createApp().app.mount('#app');
// #endif
