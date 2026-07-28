interface StorageRuntime {
  getStorageSync?: (key: string) => unknown;
  setStorageSync?: (key: string, value: unknown) => void;
  removeStorageSync?: (key: string) => void;
}

function getRuntime(): StorageRuntime | undefined {
  const runtime = globalThis as { uni?: StorageRuntime; wx?: StorageRuntime };

  if (runtime.uni) {
    return runtime.uni;
  }

  if (runtime.wx) {
    return runtime.wx;
  }

  return undefined;
}

export function readStorage<T>(key: string, fallback: T): T {
  const runtime = getRuntime();

  if (runtime?.getStorageSync) {
    try {
      const value = runtime.getStorageSync(key);
      return (value ?? fallback) as T;
    } catch (error) {
      console.warn(`读取存储失败: ${key}`, error);
    }
  }

  if (typeof globalThis.localStorage !== 'undefined') {
    try {
      const raw = globalThis.localStorage.getItem(key);
      if (!raw) {
        return fallback;
      }

      return JSON.parse(raw) as T;
    } catch (error) {
      console.warn(`读取 localStorage 失败: ${key}`, error);
    }
  }

  return fallback;
}

export function writeStorage<T>(key: string, value: T): void {
  const runtime = getRuntime();

  if (runtime?.setStorageSync) {
    try {
      runtime.setStorageSync(key, value);
      return;
    } catch (error) {
      console.warn(`写入存储失败: ${key}`, error);
    }
  }

  if (typeof globalThis.localStorage !== 'undefined') {
    try {
      globalThis.localStorage.setItem(key, JSON.stringify(value));
    } catch (error) {
      console.warn(`写入 localStorage 失败: ${key}`, error);
    }
  }
}

export function removeStorage(key: string): void {
  const runtime = getRuntime();

  if (runtime?.removeStorageSync) {
    try {
      runtime.removeStorageSync(key);
      return;
    } catch (error) {
      console.warn(`删除存储失败: ${key}`, error);
    }
  }

  if (typeof globalThis.localStorage !== 'undefined') {
    try {
      globalThis.localStorage.removeItem(key);
    } catch (error) {
      console.warn(`删除 localStorage 失败: ${key}`, error);
    }
  }
}
