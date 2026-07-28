export type StoreBusinessStatusTone = 'success' | 'warning' | 'danger' | 'primary';

export function normalizeStoreBusinessStatusCode(status?: string | null): string {
  const source = (status || '').trim();
  const upper = source.toUpperCase();

  if (['OPEN', '营业中', '正常营业'].includes(upper) || source === '营业中' || source === '正常营业') {
    return 'OPEN';
  }
  if (['PAUSED', '暂停营业'].includes(upper) || source === '暂停营业') {
    return 'PAUSED';
  }
  if (['MAINTENANCE', '维护中', '维修升级'].includes(upper) || source === '维护中' || source === '维修升级') {
    return 'MAINTENANCE';
  }
  if (['CLOSED', '已打烊', '闭店'].includes(upper) || source === '已打烊' || source === '闭店') {
    return 'CLOSED';
  }

  return upper || 'UNKNOWN';
}

export function getStoreBusinessStatusText(status?: string | null, fallback = '未设置'): string {
  const normalized = normalizeStoreBusinessStatusCode(status);

  if (normalized === 'OPEN') {
    return '营业中';
  }
  if (normalized === 'PAUSED') {
    return '暂停营业';
  }
  if (normalized === 'MAINTENANCE') {
    return '维护中';
  }
  if (normalized === 'CLOSED') {
    return '已打烊';
  }

  return (status || '').trim() || fallback;
}

export function getStoreBusinessStatusTone(status?: string | null): StoreBusinessStatusTone {
  const normalized = normalizeStoreBusinessStatusCode(status);

  if (normalized === 'OPEN') {
    return 'success';
  }
  if (normalized === 'MAINTENANCE') {
    return 'danger';
  }
  if (normalized === 'PAUSED' || normalized === 'CLOSED') {
    return 'warning';
  }

  return 'primary';
}
