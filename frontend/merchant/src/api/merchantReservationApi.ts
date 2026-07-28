import { http, type RequestOptions } from './http';

export interface MerchantCancelReservationPayload extends Record<string, unknown> {
  p_id?: string | number;
  prebook_id?: string | number;
  reservation_no?: string;
  note?: string;
}

export interface MerchantCancelReservationResponse extends Record<string, unknown> {
  success?: boolean;
  code?: number;
  msg?: string;
  message?: string;
}

export const merchantReservationApi = {
  cancelReservation(
    orderNoOrReservationNo: string | number,
    payload: MerchantCancelReservationPayload = {},
    options: RequestOptions = {},
  ) {
    const normalizedPayload: MerchantCancelReservationPayload = {
      ...payload,
    };

    if (typeof orderNoOrReservationNo === 'number' || /^\d+$/.test(String(orderNoOrReservationNo))) {
      normalizedPayload.p_id = payload.p_id ?? payload.prebook_id ?? orderNoOrReservationNo;
      normalizedPayload.prebook_id = payload.prebook_id ?? orderNoOrReservationNo;
    } else {
      normalizedPayload.reservation_no = payload.reservation_no ?? String(orderNoOrReservationNo);
    }

    return http.post<MerchantCancelReservationResponse>(
      `/orders/${encodeURIComponent(String(orderNoOrReservationNo))}/cancel-reservation`,
      normalizedPayload,
      options,
    );
  },
};

export default merchantReservationApi;
