/**
 * Snapshot-based undo/redo history. Snapshots share structure (immutable tree),
 * so each entry is cheap. Rapid edits to the same target are coalesced.
 */
export interface HistoryEntry<T> {
  state: T;
  label: string;
  time: number;
}

export class History<T> {
  private past: HistoryEntry<T>[] = [];
  private future: HistoryEntry<T>[] = [];
  private lastKey = '';
  private lastTime = 0;

  constructor(private readonly limit = 100, private readonly coalesceMs = 600) {}

  /** Record the state *before* a change. */
  push(previous: T, label: string, coalesceKey = ''): void {
    const now = Date.now();
    if (coalesceKey && coalesceKey === this.lastKey && now - this.lastTime < this.coalesceMs) {
      this.lastTime = now;
      this.future = [];
      return;
    }
    this.past.push({ state: previous, label, time: now });
    if (this.past.length > this.limit) this.past.shift();
    this.future = [];
    this.lastKey = coalesceKey;
    this.lastTime = now;
  }

  undo(current: T): HistoryEntry<T> | null {
    const entry = this.past.pop();
    if (!entry) return null;
    this.future.push({ state: current, label: entry.label, time: Date.now() });
    this.lastKey = '';
    return entry;
  }

  redo(current: T): HistoryEntry<T> | null {
    const entry = this.future.pop();
    if (!entry) return null;
    this.past.push({ state: current, label: entry.label, time: Date.now() });
    this.lastKey = '';
    return entry;
  }

  /** Break coalescing so the next change starts a new step. */
  seal(): void {
    this.lastKey = '';
  }

  clear(): void {
    this.past = [];
    this.future = [];
    this.lastKey = '';
  }

  get canUndo(): boolean {
    return this.past.length > 0;
  }

  get canRedo(): boolean {
    return this.future.length > 0;
  }

  /** Labels, newest first, for the History panel. */
  entries(): { label: string; time: number; index: number }[] {
    return this.past.map((e, index) => ({ label: e.label, time: e.time, index })).reverse();
  }

  /** Jump back to a past entry (everything after it moves to the redo stack). */
  jumpTo(index: number, current: T): T | null {
    if (index < 0 || index >= this.past.length) return null;
    let state = current;
    while (this.past.length > index) {
      const e = this.undo(state);
      if (!e) break;
      state = e.state;
    }
    return state;
  }
}
