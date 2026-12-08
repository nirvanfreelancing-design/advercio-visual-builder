/** Translation helpers backed by wp.i18n when available. */
interface WpI18n {
  __: (text: string, domain?: string) => string;
  sprintf: (format: string, ...args: unknown[]) => string;
}
const wpI18n = (): WpI18n | undefined => (globalThis as unknown as { wp?: { i18n?: WpI18n } }).wp?.i18n;

export function __(text: string): string {
  return wpI18n()?.__(text, 'advercio-visual-builder') ?? text;
}

export function sprintf(format: string, ...args: (string | number)[]): string {
  const i18n = wpI18n();
  if (i18n) return i18n.sprintf(format, ...args);
  let i = 0;
  return format.replace(/%(\d+\$)?[sd]/g, (_m, pos?: string) => String(args[pos ? parseInt(pos, 10) - 1 : i++] ?? ''));
}
