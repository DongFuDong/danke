declare const __USER_APP_ENV__: string;
declare const __USER_APP_VERSION__: string;
declare const __USER_API_VERSION__: string;
declare const __USER_ANALYTICS_ENABLED__: boolean;
declare const __USER_GRAY_ENABLED__: boolean;
declare const __USER_GRAY_ALLOW_GUEST__: boolean;
declare const __USER_GRAY_FALLBACK_URL__: string;
declare const __USER_RELEASE_CHANNEL__: string;

export interface GrayReleaseConfig {
  enabled: boolean;
  allowGuests: boolean;
  whitelistUserIds: string[];
  whitelistMobiles: string[];
  fallbackUrl: string;
  compatNotice: string;
}

export interface UserRuntimeConfig {
  appEnv: string;
  appVersion: string;
  apiVersion: string;
  analyticsEnabled: boolean;
  releaseChannel: string;
  grayRelease: GrayReleaseConfig;
}

function readCompileTimeString(name: string, fallback: string): string {
  const runtimeValue = (globalThis as Record<string, unknown>)[name];
  return typeof runtimeValue === 'string' && runtimeValue.trim() !== '' ? runtimeValue : fallback;
}

function readCompileTimeBoolean(name: string, fallback = false): boolean {
  const runtimeValue = (globalThis as Record<string, unknown>)[name];
  return typeof runtimeValue === 'boolean' ? runtimeValue : fallback;
}

const DEFAULT_RUNTIME_CONFIG: UserRuntimeConfig = {
  appEnv: readCompileTimeString('__USER_APP_ENV__', 'development'),
  appVersion: readCompileTimeString('__USER_APP_VERSION__', '0.1.0-dev'),
  apiVersion: readCompileTimeString('__USER_API_VERSION__', 'v1'),
  analyticsEnabled: readCompileTimeBoolean('__USER_ANALYTICS_ENABLED__', false),
  releaseChannel: readCompileTimeString('__USER_RELEASE_CHANNEL__', 'local'),
  grayRelease: {
    enabled: readCompileTimeBoolean('__USER_GRAY_ENABLED__', false),
    allowGuests: readCompileTimeBoolean('__USER_GRAY_ALLOW_GUEST__', false),
    whitelistUserIds: [],
    whitelistMobiles: [],
    fallbackUrl: readCompileTimeString('__USER_GRAY_FALLBACK_URL__', ''),
    compatNotice: '当前新版本正在灰度中，请从旧版本入口继续访问。',
  },
};

let resolvedRuntimeConfig: UserRuntimeConfig = { ...DEFAULT_RUNTIME_CONFIG };
let runtimeLoadPromise: Promise<UserRuntimeConfig> | null = null;

function mergeGrayRelease(base: GrayReleaseConfig, extra?: Partial<GrayReleaseConfig>): GrayReleaseConfig {
  return {
    enabled: extra?.enabled ?? base.enabled,
    allowGuests: extra?.allowGuests ?? base.allowGuests,
    whitelistUserIds: Array.isArray(extra?.whitelistUserIds) ? extra!.whitelistUserIds.map(String) : base.whitelistUserIds,
    whitelistMobiles: Array.isArray(extra?.whitelistMobiles) ? extra!.whitelistMobiles.map(String) : base.whitelistMobiles,
    fallbackUrl: extra?.fallbackUrl ?? base.fallbackUrl,
    compatNotice: extra?.compatNotice ?? base.compatNotice,
  };
}

function mergeRuntimeConfig(base: UserRuntimeConfig, extra?: Partial<UserRuntimeConfig>): UserRuntimeConfig {
  return {
    appEnv: extra?.appEnv ?? base.appEnv,
    appVersion: extra?.appVersion ?? base.appVersion,
    apiVersion: extra?.apiVersion ?? base.apiVersion,
    analyticsEnabled: extra?.analyticsEnabled ?? base.analyticsEnabled,
    releaseChannel: extra?.releaseChannel ?? base.releaseChannel,
    grayRelease: mergeGrayRelease(base.grayRelease, extra?.grayRelease),
  };
}

export function readRuntimeConfig(): UserRuntimeConfig {
  return {
    ...resolvedRuntimeConfig,
    grayRelease: {
      ...resolvedRuntimeConfig.grayRelease,
      whitelistUserIds: [...resolvedRuntimeConfig.grayRelease.whitelistUserIds],
      whitelistMobiles: [...resolvedRuntimeConfig.grayRelease.whitelistMobiles],
    },
  };
}

export function applyRuntimeConfig(config: Partial<UserRuntimeConfig>): UserRuntimeConfig {
  resolvedRuntimeConfig = mergeRuntimeConfig(resolvedRuntimeConfig, config);
  return readRuntimeConfig();
}

export async function loadRuntimeConfig(): Promise<UserRuntimeConfig> {
  if (runtimeLoadPromise) {
    return runtimeLoadPromise;
  }

  runtimeLoadPromise = (async () => {
    if (typeof fetch !== 'function') {
      return readRuntimeConfig();
    }

    try {
      const response = await fetch(`/runtime-config.json?t=${Date.now()}`, {
        headers: {
          Accept: 'application/json',
        },
      });

      if (!response.ok) {
        return readRuntimeConfig();
      }

      const payload = (await response.json()) as Partial<UserRuntimeConfig>;
      applyRuntimeConfig(payload);
      return readRuntimeConfig();
    } catch {
      return readRuntimeConfig();
    }
  })();

  return runtimeLoadPromise;
}

export function shouldShowDiagnostics(): boolean {
  const config = readRuntimeConfig();
  return config.appEnv !== 'production' || config.grayRelease.enabled;
}
