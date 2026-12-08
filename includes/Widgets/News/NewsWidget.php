<?php
/**
 * Configurable news/posts widget. One class powers the news widget family
 * (grid, list, featured, ticker, carousel, trending, most-read, live updates…).
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\News;

use Advercio\VisualBuilder\Render\RenderContext;
use Advercio\VisualBuilder\Widgets\Icons;
use Advercio\VisualBuilder\Widgets\Widget;

defined( 'ABSPATH' ) || exit;

/**
 * News widget.
 */
final class NewsWidget extends Widget {

	public const LAYOUTS = array( 'grid', 'list', 'featured', 'overlay', 'compact', 'ticker', 'carousel', 'live' );

	/**
	 * Configuration.
	 *
	 * @var array<string, mixed>
	 */
	private $config;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $config type, title, icon, layout, query, heading, keywords.
	 */
	public function __construct( array $config ) {
		$this->config = array_merge(
			array(
				'icon'     => 'globe',
				'layout'   => 'grid',
				'query'    => array(),
				'heading'  => '',
				'keywords' => array(),
				'columns'  => 3,
				'count'    => 6,
			),
			$config
		);
	}

	public function type(): string {
		return (string) $this->config['type'];
	}

	public function title(): string {
		return (string) $this->config['title'];
	}

	public function category(): string {
		return 'news';
	}

	public function icon(): string {
		return (string) $this->config['icon'];
	}

	public function keywords(): array {
		return array_merge( array( 'news', 'posts', 'articles', 'blog' ), (array) $this->config['keywords'] );
	}

	public function scripts(): array {
		return in_array( $this->config['layout'], array( 'ticker', 'carousel' ), true ) ? array( (string) $this->config['layout'] ) : array();
	}

	public function controls(): array {
		$layouts = array(
			'grid'     => __( 'Grid', 'advercio-visual-builder' ),
			'list'     => __( 'List', 'advercio-visual-builder' ),
			'featured' => __( 'Featured + list', 'advercio-visual-builder' ),
			'overlay'  => __( 'Overlay cards', 'advercio-visual-builder' ),
			'compact'  => __( 'Numbered list', 'advercio-visual-builder' ),
			'ticker'   => __( 'Ticker', 'advercio-visual-builder' ),
			'carousel' => __( 'Carousel', 'advercio-visual-builder' ),
			'live'     => __( 'Live timeline', 'advercio-visual-builder' ),
		);
		$query   = array_merge( array( 'source' => 'latest', 'count' => (int) $this->config['count'] ), (array) $this->config['query'] );
		$ticker  = 'ticker' === $this->config['layout'];
		return array(
			array( 'key' => 'heading', 'type' => 'text', 'label' => __( 'Section title', 'advercio-visual-builder' ), 'default' => (string) $this->config['heading'], 'section' => 'content' ),
			array( 'key' => 'headingLink', 'type' => 'link', 'label' => __( 'Section link ("View all")', 'advercio-visual-builder' ), 'section' => 'content' ),
			array( 'key' => 'query', 'type' => 'query', 'label' => __( 'Posts', 'advercio-visual-builder' ), 'default' => $query, 'section' => 'query' ),
			array( 'key' => 'layout', 'type' => 'select', 'label' => __( 'Layout', 'advercio-visual-builder' ), 'default' => (string) $this->config['layout'], 'options' => $layouts, 'section' => 'layout' ),
			array( 'key' => 'showImage', 'type' => 'toggle', 'label' => __( 'Image', 'advercio-visual-builder' ), 'default' => ! $ticker && 'compact' !== $this->config['layout'], 'section' => 'elements' ),
			array( 'key' => 'showCategory', 'type' => 'toggle', 'label' => __( 'Category', 'advercio-visual-builder' ), 'default' => ! $ticker, 'section' => 'elements' ),
			array( 'key' => 'showExcerpt', 'type' => 'toggle', 'label' => __( 'Excerpt', 'advercio-visual-builder' ), 'default' => in_array( $this->config['layout'], array( 'list', 'featured' ), true ), 'section' => 'elements' ),
			array( 'key' => 'excerptLength', 'type' => 'number', 'label' => __( 'Excerpt words', 'advercio-visual-builder' ), 'default' => 22, 'min' => 5, 'max' => 80, 'section' => 'elements', 'condition' => array( 'showExcerpt' => true ) ),
			array( 'key' => 'showAuthor', 'type' => 'toggle', 'label' => __( 'Author', 'advercio-visual-builder' ), 'default' => false, 'section' => 'elements' ),
			array( 'key' => 'showDate', 'type' => 'toggle', 'label' => __( 'Date', 'advercio-visual-builder' ), 'default' => ! $ticker, 'section' => 'elements' ),
			array( 'key' => 'relativeDate', 'type' => 'toggle', 'label' => __( 'Relative date ("2 hours ago")', 'advercio-visual-builder' ), 'default' => 'live' === $this->config['layout'], 'section' => 'elements' ),
			array( 'key' => 'showComments', 'type' => 'toggle', 'label' => __( 'Comments count', 'advercio-visual-builder' ), 'default' => false, 'section' => 'elements' ),
			array( 'key' => 'titleTag', 'type' => 'select', 'label' => __( 'Title tag', 'advercio-visual-builder' ), 'default' => 'h3', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => 'p' ), 'section' => 'elements' ),
			array( 'key' => 'badge', 'type' => 'text', 'label' => __( 'Badge label', 'advercio-visual-builder' ), 'default' => (string) ( $this->config['badge'] ?? '' ), 'section' => 'content', 'help' => __( 'e.g. BREAKING, LIVE, EXCLUSIVE', 'advercio-visual-builder' ) ),
			array( 'key' => 'emptyText', 'type' => 'text', 'label' => __( 'Text when no posts', 'advercio-visual-builder' ), 'default' => __( 'No stories found.', 'advercio-visual-builder' ), 'section' => 'content' ),
			self::css_control( 'columns', __( 'Columns', 'advercio-visual-builder' ), 'number', '.avb-posts', '--avb-columns', 'integer', 'layout' ),
			self::css_control( 'gap', __( 'Gap', 'advercio-visual-builder' ), 'length', '.avb-posts', '--avb-gap', 'length', 'layout' ),
			self::css_control( 'imageRatio', __( 'Image ratio', 'advercio-visual-builder' ), 'select', '.avb-post-media', 'aspect-ratio', 'ratio', 'layout', array( '16/9', '4/3', '3/2', '1/1', '3/4', '21/9' ) ),
			self::css_control( 'titleSize', __( 'Title size', 'advercio-visual-builder' ), 'length', '.avb-post-title', 'font-size', 'length', 'typography' ),
			self::css_control( 'titleColor', __( 'Title color', 'advercio-visual-builder' ), 'color', '.avb-post-title a', 'color', 'color', 'typography' ),
			self::css_control( 'accent', __( 'Accent color', 'advercio-visual-builder' ), 'color', '', '--avb-accent', 'color', 'typography' ),
			self::css_control( 'cardBg', __( 'Card background', 'advercio-visual-builder' ), 'color', '.avb-post-card', 'background-color', 'color', 'card' ),
			self::css_control( 'cardRadius', __( 'Card radius', 'advercio-visual-builder' ), 'length', '.avb-post-card', 'border-radius', 'spacing', 'card' ),
			self::css_control( 'cardShadow', __( 'Card shadow', 'advercio-visual-builder' ), 'shadow', '.avb-post-card', 'box-shadow', 'shadow', 'card' ),
		);
	}

	public function default_style(): array {
		$cols = (int) $this->config['columns'];
		return array(
			'desktop' => array( 'columns' => (string) $cols ),
			'tablet'  => array( 'columns' => (string) min( 2, $cols ) ),
			'mobile'  => array( 'columns' => '1' ),
		);
	}

	public function render( array $props, array $element, RenderContext $ctx ): string {
		$layout = in_array( $props['layout'] ?? '', self::LAYOUTS, true ) ? $props['layout'] : 'grid';
		$query  = is_array( $props['query'] ?? null ) ? $props['query'] : array();
		$posts  = PostsQuery::posts( $query, $ctx );
		$head   = $this->section_heading( $props );
		if ( ! $posts ) {
			$empty = (string) ( $props['emptyText'] ?? '' );
			return '' === $empty ? '' : $head . '<p class="avb-posts-empty">' . esc_html( $empty ) . '</p>';
		}
		switch ( $layout ) {
			case 'ticker':
				$ctx->need( 'ticker' );
				return $this->ticker( $posts, $props );
			case 'carousel':
				$ctx->need( 'carousel' );
				$slides = '';
				foreach ( $posts as $p ) {
					$slides .= '<div class="avb-slide">' . $this->card( $p, $props, 'overlay' ) . '</div>';
				}
				return $head . '<div class="avb-carousel avb-posts avb-posts--carousel" data-arrows="1" data-dots="0" data-autoplay="0" role="region" aria-roledescription="carousel" aria-label="' . esc_attr( (string) ( $props['heading'] ?: __( 'Stories', 'advercio-visual-builder' ) ) ) . '"><div class="avb-carousel-track" tabindex="0">' . $slides . '</div></div>';
			case 'featured':
				$first = array_shift( $posts );
				$rest  = '';
				foreach ( $posts as $p ) {
					$rest .= $this->card( $p, array_merge( $props, array( 'showExcerpt' => false ) ), 'list' );
				}
				return $head . '<div class="avb-posts avb-posts--featured"><div class="avb-featured-main">' . $this->card( $first, $props, 'overlay' ) . '</div><div class="avb-featured-side">' . $rest . '</div></div>';
			case 'live':
				$items = '';
				foreach ( $posts as $p ) {
					$items .= '<li>' . $this->card( $p, $props, 'live' ) . '</li>';
				}
				$badge = (string) ( $props['badge'] ?? '' );
				return $head . ( '' !== $badge ? '<span class="avb-live-badge"><span class="avb-live-dot" aria-hidden="true"></span>' . esc_html( $badge ) . '</span>' : '' ) . '<ol class="avb-posts avb-posts--live">' . $items . '</ol>';
			default:
				$cards = '';
				foreach ( $posts as $p ) {
					$cards .= $this->card( $p, $props, $layout );
				}
				$tag = 'compact' === $layout ? 'ol' : 'div';
				return $head . '<' . $tag . ' class="avb-posts avb-posts--' . esc_attr( $layout ) . '">' . $cards . '</' . $tag . '>';
		}
	}

	/**
	 * Section heading with optional "view all" link.
	 *
	 * @param array<string, mixed> $props Props.
	 */
	private function section_heading( array $props ): string {
		$heading = (string) ( $props['heading'] ?? '' );
		if ( '' === $heading ) {
			return '';
		}
		$link = $this->link_attrs( $props['headingLink'] ?? null );
		$more = '' !== $link ? '<a class="avb-section-more"' . $link . '>' . esc_html__( 'View all', 'advercio-visual-builder' ) . Icons::svg( 'chevron-right' ) . '</a>' : '';
		return '<div class="avb-section-head"><h2 class="avb-section-title">' . esc_html( $heading ) . '</h2>' . $more . '</div>';
	}

	/**
	 * Breaking news ticker.
	 *
	 * @param array<int, \WP_Post> $posts Posts.
	 * @param array<string, mixed> $props Props.
	 */
	private function ticker( array $posts, array $props ): string {
		$items = '';
		foreach ( $posts as $p ) {
			$items .= '<li><a href="' . esc_url( (string) get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>';
		}
		$label = (string) ( $props['badge'] ?? '' );
		$label = '' !== $label ? $label : __( 'Breaking', 'advercio-visual-builder' );
		return '<div class="avb-ticker" role="region" aria-label="' . esc_attr( $label ) . '"><span class="avb-ticker-label">' . esc_html( $label ) . '</span><div class="avb-ticker-viewport"><ul class="avb-ticker-track">' . $items . '</ul></div><button type="button" class="avb-ticker-pause" aria-pressed="false"><span class="screen-reader-text">' . esc_html__( 'Pause ticker', 'advercio-visual-builder' ) . '</span><span aria-hidden="true">❚❚</span></button></div>';
	}

	/**
	 * Post card.
	 *
	 * @param \WP_Post             $p      Post.
	 * @param array<string, mixed> $props  Props.
	 * @param string               $layout Layout variant.
	 */
	private function card( \WP_Post $p, array $props, string $layout ): string {
		$url   = esc_url( (string) get_permalink( $p ) );
		$title = esc_html( get_the_title( $p ) );
		$tag   = $this->tag( $props['titleTag'] ?? 'h3', array( 'h2', 'h3', 'h4', 'p' ), 'h3' );
		$media = '';
		if ( ! empty( $props['showImage'] ) && 'compact' !== $layout && 'live' !== $layout ) {
			$img   = has_post_thumbnail( $p ) ? get_the_post_thumbnail( $p, 'overlay' === $layout ? 'large' : 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) ) : '';
			$play  = has_post_format( 'video', $p ) ? '<span class="avb-post-play">' . Icons::svg( 'play' ) . '</span>' : '';
			$media = '<a class="avb-post-media' . ( '' === $img ? ' is-empty' : '' ) . '" href="' . $url . '" tabindex="-1" aria-hidden="true">' . $img . $play . '</a>';
		}
		$cat = '';
		if ( ! empty( $props['showCategory'] ) ) {
			$cats = get_the_category( $p->ID );
			if ( $cats ) {
				$cat = '<a class="avb-post-cat" href="' . esc_url( get_category_link( $cats[0] ) ) . '">' . esc_html( $cats[0]->name ) . '</a>';
			}
		}
		$meta = array();
		if ( ! empty( $props['showAuthor'] ) ) {
			$meta[] = '<span class="avb-post-author">' . esc_html( get_the_author_meta( 'display_name', (int) $p->post_author ) ) . '</span>';
		}
		if ( ! empty( $props['showDate'] ) ) {
			$date = ! empty( $props['relativeDate'] )
				/* translators: %s: human time difference */
				? sprintf( __( '%s ago', 'advercio-visual-builder' ), human_time_diff( (int) get_post_time( 'U', true, $p ), time() ) )
				: get_the_date( '', $p );
			$meta[] = '<time datetime="' . esc_attr( (string) get_the_date( DATE_W3C, $p ) ) . '">' . esc_html( (string) $date ) . '</time>';
		}
		if ( ! empty( $props['showComments'] ) ) {
			$meta[] = '<span class="avb-post-comments">' . Icons::svg( 'quote' ) . (int) get_comments_number( $p ) . '</span>';
		}
		$excerpt = '';
		if ( ! empty( $props['showExcerpt'] ) && 'compact' !== $layout ) {
			$excerpt = '<p class="avb-post-excerpt">' . esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt( $p ) ), (int) ( $props['excerptLength'] ?? 22 ) ) ) . '</p>';
		}
		$body = '<div class="avb-post-body">' . $cat . '<' . $tag . ' class="avb-post-title"><a href="' . $url . '">' . $title . '</a></' . $tag . '>' . ( $meta ? '<div class="avb-post-meta">' . implode( '<span class="avb-sep" aria-hidden="true">·</span>', $meta ) . '</div>' : '' ) . $excerpt . '</div>';
		$el   = 'compact' === $layout ? 'li' : 'article';
		return '<' . $el . ' class="avb-post-card avb-post-card--' . esc_attr( $layout ) . '">' . $media . $body . '</' . $el . '>';
	}
}
