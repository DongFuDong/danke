import { computed } from 'vue';
import { useMerchantSessionStore } from '@/stores';

export function useMerchantAuthGuard() {
  const sessionStore = useMerchantSessionStore();

  return {
    isLoggedIn: computed(() => sessionStore.isLoggedIn),
    currentRole: computed(() => sessionStore.currentRole),
  };
}
