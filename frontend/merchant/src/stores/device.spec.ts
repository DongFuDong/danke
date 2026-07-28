import type { Room } from '@/api';
import { toDeviceBindingCards, toDeviceDebugRoomCards, toDeviceStatusCards, toMonitorStreamView } from '@/types';
import { resolveMonitorAccessToken } from './deviceState';

function assert(condition: boolean, message: string): void {
  if (!condition) {
    throw new Error(message);
  }
}

function run(): void {
  const deviceCards = toDeviceBindingCards([
    {
      id: 11,
      room_id: 501,
      room_name: 'A01',
      device_name: '门锁',
      type_name: '门锁',
      status: 'ONLINE',
    },
    {
      id: 12,
      carport_id: 501,
      carport_name: 'A01',
      device_name: '投影仪',
      type_name: '投影',
      status_text: '正常',
    },
  ]);

  assert(deviceCards[0]?.roomId === '501', 'Device binding card roomId projection failed.');
  assert(deviceCards[0]?.roomName === 'A01', 'Device binding card roomName projection failed.');

  const rooms: Room[] = [
    {
      roomId: '501',
      room_id: '501',
      roomName: 'A01',
      room_name: 'A01',
      carportName: 'A01',
      carport_name: 'A01',
      roomState: 'IN_USE',
      room_state: 'IN_USE',
      roomStateText: '使用中',
      room_state_text: '使用中',
      categoryName: '棋牌包间',
      category_name: '棋牌包间',
      cateName: '棋牌包间',
      cate_name: '棋牌包间',
      featureNames: [],
      lastOrderEndAt: '2026-06-14 09:30:00',
      currentOrder: {
        order_no: 'ORDER-9001',
      },
      nextReservation: null,
      availableActions: [],
      legacy: {
        carport_name: 'A01',
        cate_name: '棋牌包间',
      },
    },
    {
      roomId: '502',
      room_id: '502',
      roomName: 'A02',
      room_name: 'A02',
      carportName: 'A02',
      carport_name: 'A02',
      roomState: 'IDLE',
      room_state: 'IDLE',
      roomStateText: '空闲',
      room_state_text: '空闲',
      categoryName: '台球区',
      category_name: '台球区',
      cateName: '台球区',
      cate_name: '台球区',
      featureNames: [],
      lastOrderEndAt: null,
      currentOrder: null,
      nextReservation: null,
      availableActions: [],
      legacy: {
        carport_name: 'A02',
        cate_name: '台球区',
      },
    },
  ];

  const debugRooms = toDeviceDebugRoomCards(rooms, deviceCards);
  assert(debugRooms.length === 2, 'Device debug room card count mismatch.');
  assert(debugRooms[0]?.roomId === '501', 'Device debug room cards should prioritize rooms with bound devices.');
  assert(debugRooms[0]?.debugRoute.includes('room_id=501'), 'Device debug route should carry room_id.');
  assert(debugRooms[0]?.deviceCountText === '已绑定 2 台设备', 'Device debug room device count text mismatch.');
  assert(debugRooms[0]?.orderText === '关联订单 ORDER-9001', 'Device debug room order context mismatch.');
  assert(debugRooms[1]?.deviceCountText === '暂未发现已绑定设备', 'Empty debug room device count text mismatch.');

  const statusCards = toDeviceStatusCards(
    [
      {
        id: 21,
        room_id: 501,
        room_name: 'A01',
        device_name: '门锁',
        type: 4,
      },
    ],
    [
      {
        type: 4,
        status: 'OFFLINE',
        status_text: '离线',
      },
    ],
    '501',
  );

  assert(statusCards[0]?.statusText === '离线', 'Device status card should fall back to matching device type status.');
  assert(statusCards[0]?.statusTone === 'danger', 'Offline device should map to danger tone.');

  const monitorStream = toMonitorStreamView(
    {
      id: 88,
      name: 'A01 监控',
      room_name: 'A01',
      play_url: 'https://example.com/live.m3u8',
      access_token: 'token-1',
      device_serial: 'SERIAL-88',
      channel_no: 1,
      platform: 'hikcloud',
    },
    'monitor_fallback',
  );

  assert(monitorStream.deviceSerial === 'SERIAL-88', 'Monitor stream device serial mapping failed.');
  assert(monitorStream.channelNo === '1', 'Monitor stream channel mapping failed.');

  assert(resolveMonitorAccessToken({ data: { token: 'nested-token' } }) === 'nested-token', 'Monitor access token nested extraction failed.');
  assert(resolveMonitorAccessToken({ accessToken: 'top-token' }) === 'top-token', 'Monitor access token direct extraction failed.');

  const batchActionCard = statusCards[0];
  assert(batchActionCard?.actions.some((item) => item.key === 'turn-device-by-room'), 'Room debug card should expose room-level device control action.');
  assert(batchActionCard?.actions.some((item) => item.key === 'projector-command'), 'Room debug card should expose projector action.');
}

run();
