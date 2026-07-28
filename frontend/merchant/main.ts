import { createSSRApp, defineComponent, h, onBeforeUnmount, onMounted, ref } from 'vue';
import App from './App.vue';
import { readMerchantSession } from './src/api';
import { pinia, bootstrapMerchantApp } from './src/stores';
import './src/styles/index.scss';

// #ifdef H5
type MerchantH5Runtime = {
  navigateTo?: (options: { url: string }) => void;
  redirectTo?: (options: { url: string }) => void;
  reLaunch?: (options: { url: string }) => void;
  switchTab?: (options: { url: string }) => void;
  navigateBack?: (options: { delta?: number }) => void;
  showToast?: (options: { title: string }) => void;
};

const merchantRuntime = globalThis as typeof globalThis & { uni?: MerchantH5Runtime };
const merchantTapBridgeKey = '__SUPEREGGSHELL_MERCHANT_H5_TAP_BRIDGE__';

type MerchantListenerBucket = {
  tap: Set<EventListenerOrEventListenerObject>;
  click: Set<EventListenerOrEventListenerObject>;
};

function installMerchantTapBridge() {
  if (typeof document === 'undefined' || typeof EventTarget === 'undefined') {
    return;
  }

  if ((merchantRuntime as Record<string, unknown>)[merchantTapBridgeKey]) {
    return;
  }

  const listenerRegistry = new WeakMap<EventTarget, MerchantListenerBucket>();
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

  (merchantRuntime as Record<string, unknown>)[merchantTapBridgeKey] = true;
}

installMerchantTapBridge();

const merchantPageModules = import.meta.glob('./src/pages/**/*.vue', { eager: true }) as Record<
  string,
  { default: unknown }
>;

const merchantPageMap = new Map<string, unknown>(
  Object.entries(merchantPageModules).map(([path, mod]) => {
    const route = path.replace(/^\.\/src/, '').replace(/\.vue$/, '');
    return [route, mod.default];
  }),
);

function normalizeMerchantRoute(pathname: string) {
  const clean = pathname.replace(/\/+$/, '') || '/';
  if (clean === '/') {
    return readMerchantSession().token ? '/pages/home/index' : '/pages/auth/login';
  }
  return clean.startsWith('/pages/') ? clean : `/pages${clean}`;
}

const MerchantH5Root = defineComponent({
  name: 'MerchantH5Root',
  setup() {
    const currentPath = ref(normalizeMerchantRoute(globalThis.location?.pathname || '/'));
    const update = () => {
      currentPath.value = normalizeMerchantRoute(globalThis.location?.pathname || '/');
    };

    const nav = (target: string) => {
      if (globalThis.history) {
        globalThis.history.pushState({}, '', target);
        update();
      }
    };

    merchantRuntime.uni ||= {};
    merchantRuntime.uni.navigateTo = ({ url }: { url: string }) => nav(url);
    merchantRuntime.uni.redirectTo = ({ url }: { url: string }) => nav(url);
    merchantRuntime.uni.reLaunch = ({ url }: { url: string }) => nav(url);
    merchantRuntime.uni.switchTab = ({ url }: { url: string }) => nav(url);
    merchantRuntime.uni.navigateBack = ({ delta = 1 }: { delta?: number }) => {
      merchantRuntime.history?.go(-Math.max(delta, 1));
      update();
    };
    merchantRuntime.uni.showToast = ({ title }: { title: string }) => {
      console.info(`[merchant-toast] ${title}`);
    };

    onMounted(() => globalThis.addEventListener?.('popstate', update));
    onBeforeUnmount(() => globalThis.removeEventListener?.('popstate', update));

    return () => {
      const component = merchantPageMap.get(currentPath.value) || merchantPageMap.get('/pages/home/index');
      return component ? h(component as never) : h('view');
    };
  },
});
// #endif

function createRootComponent() {
  // #ifdef H5
  return MerchantH5Root;
  // #endif
  return App;
}

export function createApp() {
  const app = createSSRApp(createRootComponent());

  app.use(pinia);
  void bootstrapMerchantApp(pinia);

  return {
    app,
    pinia,
  };
}

// #ifdef H5
createApp().app.mount('#app');
// #endif
