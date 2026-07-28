import { computed } from 'vue';
import { useMerchantSessionStore } from '@/stores';

export function useMerchantRole() {
  const sessionStore = useMerchantSessionStore();

  return {
    currentRole: computed(() => sessionStore.session?.currentRole || 'staff'),
    roleSet: computed(() => sessionStore.session?.roleSet || ['staff']),
  };
}
