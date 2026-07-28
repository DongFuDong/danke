import { computed } from 'vue';
import { useMerchantSessionStore } from '@/stores';
import { hasActionPermission, hasMenuPermission, hasPagePermission } from '@/utils/merchantPermissions';

export function usePermissionAccess() {
  const sessionStore = useMerchantSessionStore();

  return {
    hasMenuPermission: (permissionCode?: string) =>
      hasMenuPermission(sessionStore.session?.menuPermissions || [], permissionCode),
    hasPagePermission: (permissionCode?: string) =>
      hasPagePermission(sessionStore.session?.pagePermissions || [], permissionCode),
    hasActionPermission: (permissionCode?: string) =>
      hasActionPermission(sessionStore.session?.actionPermissions || [], permissionCode),
    menus: computed(() => sessionStore.menus),
  };
}
