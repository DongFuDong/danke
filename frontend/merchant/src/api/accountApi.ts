import { http, type RequestOptions } from './http';
import type { MerchantContextResource } from './types/merchant';

export const accountApi = {
  getCurrentContext(options: RequestOptions = {}) {
    return http.get<MerchantContextResource>('/me/context', options);
  },
};

export default accountApi;
