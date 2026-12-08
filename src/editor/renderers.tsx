/**
 * Client renderers for static widgets. Markup mirrors the PHP renderers so
 * the canvas looks like the published page without a server round trip.
 */
import type { ReactNode } from 'react';
import type { ElementNode } from '../shared/types';
import { config } from '../shared/config';
import { sanitizeHtml } from './sanitize-html';
import { __ } from '../shared/i18n';

type Props = Record<string, unknown>;

interface Media {
  id?: number;
  url?: string;
  alt?: string;
}

interface Link {
  url?: string;
  newTab?: boolean;
  nofollow?: boolean;
}

export function Svg({ name, label }: { name: string; label?: string }) {
  const inner = config().icons[name];
  if (!inner) return null;
  return (
    <svg
      className="avb-icon"
      viewBox="0 0 24 24"
      width="1em"
      height="1em"
      fill="none"
      stroke="currentColor"
      strokeWidth={2}
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden={label ? undefined : true}
      role={label ? 'img' : undefined}
      aria-label={label || undefined}
      dangerouslySetInnerHTML={{ __html: inner }}
    />
  );
}

const str = (v: unknown, d = ''): string => (typeof v === 'string' ? v : typeof v === 'number' ? String(v) : d);

/** Links never navigate inside the editor. */
function A({ link, className, children }: { link: unknown; className?: string; children: ReactNode }) {
  const l = (link ?? {}) as Link;
  if (!l.url) return <>{children}</>;
  return (
    <a className={className} href={l.url} onClick={(e) => e.preventDefault()} target={l.newTab ? '_blank' : undefined} rel={l.newTab ? 'noopener' : undefined}>
      {children}
    </a>
  );
}

function Img({ media, className }: { media: unknown; className?: string }) {
  const m = (media ?? {}) as Media;
  if (!m.url) return null;
  return <img className={className} src={m.url} alt={m.alt ?? ''} loading="lazy" decoding="async" draggable={false} />;
}

type Renderer = (props: Props, el: ElementNode) => ReactNode;

const HEADING_TAGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span'];

export const renderers: Record<string, Renderer> = {
  heading: (p) => {
    const Tag = (HEADING_TAGS.includes(str(p.tag)) ? str(p.tag) : 'h2') as 'h2';
    return (
      <Tag className="avb-heading-title" data-avb-inline="text">
        <A link={p.link}>{str(p.text)}</A>
      </Tag>
    );
  },
  text: (p) => <div className="avb-text-content" data-avb-inline="content" dangerouslySetInnerHTML={{ __html: sanitizeHtml(str(p.content)) }} />,
  image: (p) => {
    const media = p.image as Media | undefined;
    if (!media?.url) return <div className="avb-placeholder avb-placeholder--image">{__('Choose an image')}</div>;
    return (
      <figure className="avb-figure">
        <A link={p.link}>
          <Img media={media} className="avb-image-img" />
        </A>
        {str(p.caption) && <figcaption>{str(p.caption)}</figcaption>}
      </figure>
    );
  },
  button: (p) => {
    const icon = str(p.icon) ? <Svg name={str(p.icon)} /> : null;
    const text = (
      <span className="avb-button-text" data-avb-inline="text">
        {str(p.text)}
      </span>
    );
    const cls = `avb-button avb-button--${str(p.variant, 'primary')}`;
    const body = p.iconPosition === 'before' ? [icon, text] : [text, icon];
    return (p.link as Link)?.url ? (
      <a className={cls} href={(p.link as Link).url} onClick={(e) => e.preventDefault()}>
        {body}
      </a>
    ) : (
      <span className={cls}>{body}</span>
    );
  },
  icon: (p) => (
    <A link={p.link} className="avb-icon-link">
      <Svg name={str(p.icon, 'star')} label={str(p.label)} />
    </A>
  ),
  divider: () => <hr className="avb-divider-line" />,
  spacer: () => <span className="avb-spacer-inner" aria-hidden="true" />,
  'icon-list': (p) => {
    const items = Array.isArray(p.items) ? (p.items as Props[]) : [];
    const Tag = p.ordered ? 'ol' : 'ul';
    return (
      <Tag className="avb-list">
        {items.map((item, i) => (
          <li key={str(item._id, String(i))}>
            <A link={item.link}>
              {str(item.icon) && <Svg name={str(item.icon)} />}
              <span>{str(item.text)}</span>
            </A>
          </li>
        ))}
      </Tag>
    );
  },
};

export function hasClientRenderer(type: string): boolean {
  return type in renderers;
}
