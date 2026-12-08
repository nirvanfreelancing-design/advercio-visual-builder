/** Singletons for the running editor (persistence instance). */
import type { Persistence } from './persistence';

let p: Persistence | null = null;

export function setPersistence(x: Persistence): void {
  p = x;
}

export function persistence(): Persistence {
  if (!p) throw new Error('Persistence not initialised');
  return p;
}
