import { computed } from 'vue';
import { useAuthStore } from '@/stores';

export function useAuthGuard() {
  const authStore = useAuthStore();

  return {
    isLoggedIn: computed(() => authStore.isLoggedIn),
    requiresBindMobile: computed(() => authStore.requiresBindMobile),
    ensureLoggedIn() {
      return authStore.isLoggedIn;
    },
  };
}
