export function stringifyId(value: unknown): string {
  if (typeof value === 'number' && Number.isFinite(value)) {
    return String(value);
  }

  if (typeof value === 'string' && value.trim() !== '') {
    return value.trim();
  }

  return '';
}

export function readStringValue(value: unknown, fallback = ''): string {
  return typeof value === 'string' && value.trim() !== '' ? value.trim() : fallback;
}

export function readNullableString(value: unknown, fallback = ''): string {
  if (value === null || value === undefined) {
    return fallback;
  }

  if (typeof value === 'number' && Number.isFinite(value)) {
    return String(value);
  }

  return readStringValue(value, fallback);
}

export function readNumberValue(value: unknown, fallback = 0): number {
  if (typeof value === 'number' && Number.isFinite(value)) {
    return value;
  }

  if (typeof value === 'string' && value.trim() !== '') {
    const numeric = Number(value);
    return Number.isFinite(numeric) ? numeric : fallback;
  }

  return fallback;
}

export function summarizeList(items: string[], emptyText = '无'): string {
  const filtered = items.map((item) => item.trim()).filter(Boolean);
  return filtered.length > 0 ? filtered.join(' / ') : emptyText;
}

export function toDateTimeText(value: unknown, fallback = '-'): string {
  const text = readStringValue(value, fallback);
  return text === fallback ? fallback : text.replace('T', ' ').slice(0, 16);
}
