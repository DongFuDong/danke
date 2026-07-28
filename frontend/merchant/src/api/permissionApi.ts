import type { RequestOptions } from './http';
import { http } from './http';
import type { MerchantMenuResource, MerchantPermissionResource } from './types/merchant';

export const permissionApi = {
  listPermissions(options: RequestOptions = {}) {
    return http.get<MerchantPermissionResource[]>('/me/permissions', options);
  },

  getMenuTree(options: RequestOptions = {}) {
    return http.get<MerchantMenuResource[]>('/me/menus', options);
  },
};

export default permissionApi;
