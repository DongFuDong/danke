import { createPinia, setActivePinia } from 'pinia';
import { useAuthStore } from './auth';

function assert(condition: boolean, message: string): void {
  if (!condition) {
    throw new Error(message);
  }
}

const storage = new Map<string, string>();

(globalThis as { localStorage?: Storage }).localStorage = {
  getItem(key: string) {
    return storage.get(key) ?? null;
  },
  setItem(key: string, value: string) {
    storage.set(key, value);
  },
  removeItem(key: string) {
    storage.delete(key);
  },
  clear() {
    storage.clear();
  },
  key(index: number) {
    return Array.from(storage.keys())[index] ?? null;
  },
  get length() {
    return storage.size;
  },
} as Storage;

async function run(): Promise<void> {
  setActivePinia(createPinia());
  localStorage.clear();

  const authStore = useAuthStore();

  authStore.resetToFullAccessMock();
  assert(authStore.isAuthenticated, 'Mock admin session should be authenticated.');
  assert(authStore.hasPermission('page.store'), 'Semantic page permission should be available.');
  assert(authStore.hasPermission('admin.store.list'), 'Legacy admin permission should map to semantic page permission.');
  assert(authStore.hasPermission(['menu.store', 'page.store']), 'Menu and page permission should both pass.');
  assert(authStore.hasAnyPermission(['page.unknown', 'page.store']), 'Any permission helper should pass when one permission exists.');
  assert(!authStore.hasPermission('page.unknown'), 'Unknown permission should not pass.');

  authStore.logout();
  assert(!authStore.isAuthenticated, 'Logout should clear admin session.');
}

void run();
