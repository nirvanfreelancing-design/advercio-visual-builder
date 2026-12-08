import { afterEach, describe, expect, it, vi } from 'vitest';
import { History } from '../../src/engine/history';

afterEach(() => vi.useRealTimers());

describe('History', () => {
  it('undoes and redoes in order, and a new change clears redo', () => {
    const h = new History<number>();
    h.push(0, 'a');
    h.push(1, 'b');
    expect(h.undo(2)?.state).toBe(1);
    expect(h.undo(1)?.state).toBe(0);
    expect(h.undo(0)).toBeNull();
    expect(h.redo(0)?.state).toBe(1);
    h.push(1, 'c');
    expect(h.redo(5)).toBeNull();
  });

  it('coalesces rapid edits with the same key, but not after the window', () => {
    vi.useFakeTimers();
    const h = new History<string>(100, 600);
    h.push('v0', 'type', 'el1.text');
    vi.advanceTimersByTime(100);
    h.push('v1', 'type', 'el1.text');
    expect(h.undo('v2')?.state).toBe('v0');
    expect(h.undo('v0')).toBeNull();
    h.redo('v0');
    h.push('x0', 'type', 'k');
    vi.advanceTimersByTime(700);
    h.push('x1', 'type', 'k');
    expect(h.undo('x2')?.state).toBe('x1');
  });

  it('seal() starts a new step and the limit drops the oldest', () => {
    const h = new History<number>(2);
    h.push(0, 'a', 'k');
    h.seal();
    h.push(1, 'a', 'k');
    h.push(2, 'a');
    expect(h.undo(3)?.state).toBe(2);
    expect(h.undo(2)?.state).toBe(1);
    expect(h.undo(1)).toBeNull();
  });
});
