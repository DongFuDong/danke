import {
  normalizePointsAccount,
  normalizePointsTransactionList,
  normalizeSignInResult,
} from './compat/memberCompat';
import { http, type RequestOptions } from './http';

export interface PointsTransactionListParams {
  page?: number;
  page_size?: number;
  direction?: string;
  transaction_type?: string;
}

export interface SignInPayload {
  occurred_at?: string;
}

export const pointsApi = {
  getPointsAccount(options: RequestOptions = {}) {
    return http.get<unknown>('/points', options).then(normalizePointsAccount);
  },

  listPointsTransactions(
    params: PointsTransactionListParams = {},
    options: RequestOptions = {},
  ) {
    return http
      .get<unknown>('/points/transactions', {
        ...options,
        query: {
          ...params,
          ...options.query,
        },
      })
      .then(normalizePointsTransactionList);
  },

  signIn(payload: SignInPayload = {}, options: RequestOptions = {}) {
    return http
      .post<unknown>('/sign-in', payload, {
        ...options,
        idempotencyKey: options.idempotencyKey || payload.occurred_at || 'user-sign-in',
      })
      .then(normalizeSignInResult);
  },
};

export default pointsApi;
