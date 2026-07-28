import { normalizeRoom } from './compat/storeRoomCompat';
import { http, type RequestOptions } from './http';
import type { Room } from './types/storeRoom';

export type RoomStateTransitionAction =
  | 'lock_room'
  | 'unlock_room'
  | 'mark_maintenance'
  | 'resume_room'
  | 'queue_cleaning'
  | 'start_cleaning'
  | 'finish_cleaning'
  | 'mark_renovation'
  | 'force_finish_order'
  | string;

export interface RoomStateTransitionPayload extends Record<string, unknown> {
  action: RoomStateTransitionAction;
  remark?: string;
}

function transition(
  roomId: string | number,
  payload: RoomStateTransitionPayload,
  options: RequestOptions = {},
): Promise<Room> {
  return http
    .post<unknown>(`/rooms/${encodeURIComponent(String(roomId))}/state-transitions`, payload, options)
    .then(normalizeRoom);
}

export const roomStateApi = {
  transition,

  lock(roomId: string | number, remark?: string, options: RequestOptions = {}) {
    return transition(roomId, { action: 'lock_room', remark }, options);
  },

  unlock(roomId: string | number, remark?: string, options: RequestOptions = {}) {
    return transition(roomId, { action: 'unlock_room', remark }, options);
  },

  markMaintenance(roomId: string | number, remark?: string, options: RequestOptions = {}) {
    return transition(roomId, { action: 'mark_maintenance', remark }, options);
  },

  resume(roomId: string | number, remark?: string, options: RequestOptions = {}) {
    return transition(roomId, { action: 'resume_room', remark }, options);
  },

  queueCleaning(roomId: string | number, remark?: string, options: RequestOptions = {}) {
    return transition(roomId, { action: 'queue_cleaning', remark }, options);
  },

  startCleaning(roomId: string | number, remark?: string, options: RequestOptions = {}) {
    return transition(roomId, { action: 'start_cleaning', remark }, options);
  },

  finishCleaning(roomId: string | number, remark?: string, options: RequestOptions = {}) {
    return transition(roomId, { action: 'finish_cleaning', remark }, options);
  },
};

export default roomStateApi;
