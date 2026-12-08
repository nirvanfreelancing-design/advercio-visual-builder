// @vitest-environment node
import { describe, expect, it } from 'vitest';
// @ts-expect-error -- plain ESM build helper without type declarations
import { extractPhp, extractTs, readString } from '../../scripts/make-pot.mjs';

type Found = { id: string; plural?: string; ctx?: string; ref: string; comment?: string };

describe('make-pot extraction', () => {
  it('reads PHP and JS string escapes', () => {
    expect(readString(String.raw`'It\'s \n'`, 0, 'php')[0]).toBe("It's \\n");
    expect(readString(String.raw`"Line\n"`, 0, 'php')[0]).toBe('Line\n');
    expect(readString('"Hi $name"', 0, 'php')).toBeNull(); // interpolated: not a constant
    expect(readString(String.raw`'Don\'t'`, 0, 'js')[0]).toBe("Don't");
  });

  it('keeps only calls in the plugin text domain, with context, plurals and translator comments', () => {
    const src = `<?php
__( 'Mine', 'advercio-visual-builder' );
__( 'Theirs', 'other-domain' );
__( $dynamic, 'advercio-visual-builder' );
/* translators: %s: name */
$a = sprintf( __( 'Hello %s', 'advercio-visual-builder' ), $n );
_x( 'Post', 'noun', 'advercio-visual-builder' );
_n( '%d item', '%d items', count( $x ), 'advercio-visual-builder' );
$obj->__( 'Method', 'advercio-visual-builder' );
esc_html__( 'Joined ' . 'string', 'advercio-visual-builder' );
`;
    const found = extractPhp(src, 'x.php') as Found[];
    expect(found.map((f) => f.id)).toEqual(['Mine', 'Hello %s', 'Post', '%d item', 'Joined string']);
    expect(found[1]).toMatchObject({ comment: 'translators: %s: name', ref: 'x.php:6' });
    expect(found[0].comment).toBeUndefined();
    expect(found[2].ctx).toBe('noun');
    expect(found[3].plural).toBe('%d items');
  });

  it('extracts the TypeScript wrapper calls only for literal text', () => {
    const found = extractTs(`__('Save'); __(label); obj.__('No'); __('Two', x);`, 'assets/editor.js') as Found[];
    expect(found.map((f) => f.id)).toEqual(['Save']);
  });
});
