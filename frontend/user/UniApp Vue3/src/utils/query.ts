export function readQueryValue(query: Record<string, unknown>, key: string): string {
  const value = query[key];

  if (typeof value === 'string' && value.trim() !== '') {
    return value.trim();
  }

  if (typeof value === 'number' && Number.isFinite(value)) {
    return String(value);
  }

  return '';
}
