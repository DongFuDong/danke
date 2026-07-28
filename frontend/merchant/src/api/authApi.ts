import { clearMerchantSession, http, saveMerchantSession, type QueryParams, type RequestOptions } from './http';
import type { MerchantAuthLoginPayload, MerchantAuthOption, MerchantContextResource, MerchantLegacyLoginPayload } from './types/merchant';

function normalizeIdValue(value: unknown): string | number | null {
  return typeof value === 'string' || typeof value === 'number' ? value : null;
}

export const authApi = {
  getAccountOptions(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    return http.get<MerchantAuthOption[]>('/auth/account-options', {
      ...options,
      query: {
        ...(query as QueryParams),
        ...options.query,
      },
    });
  },

  login(payload: MerchantAuthLoginPayload, options: RequestOptions = {}) {
    return http.post<MerchantContextResource>('/auth/login', payload, options).then((context) => {
      const session = context.session || {};
      const loginResult = (context as MerchantContextResource & {
        token?: string;
        access_token?: string;
        session_id?: string;
        login_result?: Record<string, unknown>;
      }).login_result || {};
      const token =
        String(
          session.accessToken
          || session.access_token
          || session.token
          || (context as Record<string, unknown>).token
          || (context as Record<string, unknown>).access_token
          || loginResult.access_token
          || loginResult.token
          || '',
        );
      const sessionId =
        String(
          session.sessionId
          || session.session_id
          || (context as Record<string, unknown>).session_id
          || loginResult.session_id
          || loginResult.sessionId
          || '',
        );
      const currentStoreId =
        normalizeIdValue(
          context.currentStoreId
          ?? context.current_store_id
          ?? context.currentStore?.storeId
          ?? context.current_store?.store_id
          ?? loginResult.current_store_id
          ?? loginResult.currentStoreId,
        );

      saveMerchantSession({
        token,
        sessionId,
        current_store_id: currentStoreId,
      });

      return context;
    });
  },

  loginLegacy(payload: MerchantLegacyLoginPayload, options: RequestOptions = {}) {
    return http
      .post<Record<string, unknown>>('/api/index/storeLogin', payload, {
        ...options,
        successCodes: [0, 200],
        unwrapData: false,
      })
      .then((response) => {
        const data = (response.data as Record<string, unknown> | undefined) || response;

      saveMerchantSession({
        token: String(data.token || response.token || ''),
      });

      return response;
      });
  },

  authLoginByStoreAuthcode(storeAuthcode: string, options: RequestOptions = {}) {
    saveMerchantSession({
      token: storeAuthcode,
      storeAuthcode,
    });

    return http.post<MerchantContextResource>('/me/context', {}, options).then((context) => {
      const session = context.session || {};

      saveMerchantSession({
        token: String(session.accessToken || session.access_token || session.token || storeAuthcode || ''),
        sessionId: String(session.sessionId || session.session_id || ''),
        current_store_id: normalizeIdValue(
          context.currentStoreId ?? context.current_store_id ?? context.currentStore?.storeId ?? context.current_store?.store_id,
        ),
        storeAuthcode,
      });

      return context;
    });
  },

  logout(options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/auth/logout', {}, options).finally(() => {
      clearMerchantSession();
    });
  },
};

export default authApi;
