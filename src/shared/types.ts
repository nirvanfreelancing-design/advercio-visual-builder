/**
 * Shared types for the document model and editor configuration.
 * Mirrors DOCUMENT_SCHEMA.md and the PHP sanitizer.
 */

export const SCHEMA_VERSION = 1;

export type Device = 'desktop' | 'laptop' | 'tablet' | 'mobile';
export type StyleState = Device | 'hover';
export const DEVICES: Device[] = ['desktop', 'laptop', 'tablet', 'mobile'];
export const STYLE_STATES: StyleState[] = ['desktop', 'laptop', 'tablet', 'mobile', 'hover'];

export type StyleMap = Partial<Record<StyleState, Record<string, string>>>;

export interface DynamicBinding {
  tag: string;
  settings?: Record<string, string>;
  fallback?: string;
}

export interface Advanced {
  cssId?: string;
  cssClasses?: string;
  hideOn?: Device[];
  animation?: { type: string; duration: number; delay: number };
  hoverEffect?: string;
  conditions?: { login?: 'in' | 'out'; roles?: string[]; from?: string; to?: string };
  click?: { action: 'popup' | 'scroll' | 'toggle'; target: string };
  ariaLabel?: string;
}

export interface ElementNode {
  id: string;
  type: string;
  name?: string;
  props: Record<string, unknown>;
  style: StyleMap;
  advanced?: Advanced;
  dynamic?: Record<string, DynamicBinding>;
  locked?: boolean;
  hidden?: boolean;
  children?: ElementNode[];
}

export interface DocumentSettings {
  layout?: 'default' | 'canvas' | 'full-width';
  hideTitle?: boolean;
  previewPostId?: number;
  bodyClass?: string;
  pageStyle?: StyleMap;
  sticky?: boolean;
  dismissible?: boolean;
  popup?: {
    trigger: string;
    delay: number;
    scroll: number;
    frequency: string;
    days: number;
    position: string;
    width: string;
    overlay: boolean;
    closeOnOverlay: boolean;
    showClose: boolean;
    label: string;
  };
}

export interface BuilderDocument {
  schemaVersion: number;
  type: string;
  settings: DocumentSettings;
  elements: ElementNode[];
}

export interface ControlCss {
  selector: string;
  property: string;
  type: string;
  enum?: string[];
}

export interface Control {
  key: string;
  type: string;
  label: string;
  default?: unknown;
  tab?: 'content' | 'layout' | 'style' | 'advanced';
  section?: string;
  options?: Record<string, string>;
  fields?: Control[];
  titleField?: string;
  dynamic?: boolean;
  inline?: boolean;
  condition?: Record<string, unknown>;
  placeholder?: string;
  help?: string;
  min?: number;
  max?: number;
  css?: ControlCss;
  mediaType?: string;
  templateTypes?: string[];
}

export interface WidgetSchema {
  type: string;
  title: string;
  category: string;
  icon: string;
  keywords: string[];
  isContainer: boolean;
  controls: Control[];
  defaultStyle: StyleMap;
  preview: 'client' | 'server';
}

export interface StylePropDef {
  css: string;
  type: string;
  enum: string[];
}

export interface Settings {
  breakpoints: Record<'laptop' | 'tablet' | 'mobile', number>;
  boxedWidth: string;
  colors: { slug: string; name: string; value: string }[];
  fonts: { slug: string; name: string; family: string; weight: string; size: string; lineHeight: string }[];
  button: { background: string; color: string; radius: string; padding: string };
  loadFrontendCssGlobally: boolean;
}

export interface PostInfo {
  id: number;
  title: string;
  status: string;
  type: string;
  docType: string;
  link: string;
  previewUrl: string;
  canPublish: boolean;
  modified: string;
}

export interface SharedConfig {
  version: string;
  restUrl: string;
  wpRestUrl: string;
  nonce: string;
  adminUrl: string;
  siteUrl: string;
  styleProps: Record<string, StylePropDef>;
  patterns: Record<string, string>;
  layoutKeys: string[];
  breakpoints: Record<'laptop' | 'tablet' | 'mobile', number>;
  settings: Settings;
  icons: Record<string, string>;
  dynamicTags: Record<string, { label: string; group: string; returns: string }>;
  templateTypes: Record<string, string>;
  locationTypes: string[];
  conditionRules: Record<string, { label: string; group: string; ids: string }>;
  caps: { unfilteredHtml: boolean; manageDesign: boolean; templates: boolean };
}

export interface EditorConfig extends SharedConfig {
  widgets: WidgetSchema[];
  postId: number;
  post: PostInfo;
  backUrl: string;
  wpEditUrl: string;
  user: { id: number; name: string };
}

export interface TemplateSummary {
  id: number;
  title: string;
  type: string;
  status: string;
  category: string;
  conditions: Condition[];
  priority: number;
  modified: string;
  author: string;
  editUrl: string;
}

export interface Condition {
  type: 'include' | 'exclude';
  rule: string;
  ids: number[];
  postType: string;
}
