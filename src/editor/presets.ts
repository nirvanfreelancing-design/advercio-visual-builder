/** Layout presets: rows of columns built from flex containers. */
import type { ElementNode, StyleMap } from '../shared/types';
import { createElement } from '../engine/document';
import { widgetSchema } from '../shared/config';

export interface LayoutPreset {
  id: string;
  label: string;
  /** Column widths in percent (flex-basis). */
  columns: number[];
  grid?: string;
}

export const LAYOUT_PRESETS: LayoutPreset[] = [
  { id: 'one', label: '1 column', columns: [100] },
  { id: 'two', label: '2 columns', columns: [50, 50] },
  { id: 'three', label: '3 columns', columns: [33, 33, 33] },
  { id: 'four', label: '4 columns', columns: [25, 25, 25, 25] },
  { id: 'third-left', label: '33 / 66', columns: [33, 66] },
  { id: 'third-right', label: '66 / 33', columns: [66, 33] },
  { id: 'sidebar', label: '25 / 75', columns: [25, 75] },
  { id: 'center', label: '25 / 50 / 25', columns: [25, 50, 25] },
  { id: 'grid-3', label: 'Grid 3 × 2', columns: [33, 33, 33, 33, 33, 33], grid: 'repeat(3, minmax(0, 1fr))' },
  { id: 'grid-4', label: 'Grid 4 × 2', columns: [25, 25, 25, 25, 25, 25, 25, 25], grid: 'repeat(4, minmax(0, 1fr))' },
];

export function buildPreset(id: string): ElementNode {
  const p = LAYOUT_PRESETS.find((x) => x.id === id) ?? LAYOUT_PRESETS[0];
  const schema = widgetSchema('container');
  if (!schema) throw new Error('Container widget missing');
  const cols = p.columns.length;
  const children =
    cols === 1
      ? []
      : p.columns.map(() =>
          createElement(schema, {
            props: { contentWidth: 'full' },
            style: p.grid ? { desktop: { display: 'flex', flexDirection: 'column' } } : { desktop: { display: 'flex', flexDirection: 'column', flexGrow: '1', flexBasis: '0px', minWidth: '0px' }, mobile: { flexBasis: '100%' } },
          }),
        );
  const ratio = p.columns.map((w) => `${w}fr`).join(' ');
  const style: StyleMap = p.grid
    ? { desktop: { display: 'grid', gridTemplateColumns: p.grid, gap: '24px', padding: '40px 20px' }, mobile: { gridTemplateColumns: '1fr' } }
    : cols === 1
      ? { desktop: { display: 'flex', flexDirection: 'column', padding: '40px 20px' } }
      : { desktop: { display: 'grid', gridTemplateColumns: ratio, gap: '24px', padding: '40px 20px' }, mobile: { gridTemplateColumns: '1fr' } };
  if (!p.grid && cols > 1) for (const c of children) c.style = { desktop: { display: 'flex', flexDirection: 'column', gap: '16px', minWidth: '0px' } };
  return createElement(schema, { props: { contentWidth: 'boxed' }, style, children });
}
