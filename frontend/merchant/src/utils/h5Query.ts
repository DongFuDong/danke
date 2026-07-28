function readSearchParams(): URLSearchParams | null {
  if (typeof globalThis === 'undefined' || !globalThis.location?.search) {
    return null;
  }

  try {
    return new URLSearchParams(globalThis.location.search);
  } catch {
    return null;
  }
}

export function readH5QueryValue(key: string): string {
  const params = readSearchParams();
  const value = params?.get(key) || '';
  return value.trim();
}
