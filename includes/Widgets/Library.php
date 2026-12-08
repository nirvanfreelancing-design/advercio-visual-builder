<?php
/**
 * Core widget list.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets;

use Advercio\VisualBuilder\Widgets\Advanced;
use Advercio\VisualBuilder\Widgets\Basic;
use Advercio\VisualBuilder\Widgets\News;
use Advercio\VisualBuilder\Widgets\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Instantiates the core widgets.
 */
final class Library {

	/**
	 * Core widgets.
	 *
	 * @return array<int, Widget>
	 */
	public static function core_widgets(): array {
		$widgets = array(
			new Basic\Container(),
			new Basic\Heading(),
			new Basic\Text(),
			new Basic\Image(),
			new Basic\Button(),
			new Basic\Icon(),
			new Basic\Divider(),
			new Basic\Spacer(),
			new Basic\IconList(),
			new Basic\Video(),
			new Basic\Audio(),
			new Basic\Gallery(),
			new Basic\Carousel(),
			new Basic\Testimonial(),
			new Basic\Counter(),
			new Basic\Progress(),
			new Basic\SocialIcons(),
			new Basic\Html(),
			new Basic\Shortcode(),
			new Advanced\Tabs(),
			new Advanced\Accordion(),
			new Advanced\Toggle(),
			new Advanced\Faq(),
			new Advanced\Countdown(),
			new Advanced\PricingTable(),
			new Advanced\Form(),
			new Advanced\Search(),
			new Advanced\Map(),
			new Advanced\Table(),
			new Advanced\Timeline(),
			new Advanced\TeamMember(),
			new Advanced\Cta(),
			new Advanced\TemplateWidget(),
			new News\AuthorProfile(),
			new News\AdSlot(),
			new Theme\SiteLogo(),
			new Theme\NavMenu(),
			new Theme\FeaturedImage(),
			new Theme\PostContent(),
			new Theme\PostMeta(),
			new Theme\Breadcrumbs(),
			new Theme\PostNavigation(),
			new Theme\Comments(),
			new Theme\Pagination(),
		);
		foreach ( self::news_configs() as $config ) {
			$widgets[] = new News\NewsWidget( $config );
		}
		foreach ( self::theme_text_configs() as $config ) {
			$widgets[] = new Theme\ThemeText( $config );
		}
		return $widgets;
	}

	/**
	 * News widget family.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function news_configs(): array {
		return array(
			array( 'type' => 'news-ticker', 'title' => __( 'Breaking News Ticker', 'advercio-visual-builder' ), 'icon' => 'bolt', 'layout' => 'ticker', 'count' => 8, 'badge' => __( 'Breaking', 'advercio-visual-builder' ), 'keywords' => array( 'breaking', 'marquee' ) ),
			array( 'type' => 'latest-news', 'title' => __( 'Latest News', 'advercio-visual-builder' ), 'icon' => 'clock', 'layout' => 'list', 'count' => 5, 'heading' => __( 'Latest News', 'advercio-visual-builder' ) ),
			array( 'type' => 'trending-news', 'title' => __( 'Trending News', 'advercio-visual-builder' ), 'icon' => 'trending', 'layout' => 'compact', 'count' => 5, 'heading' => __( 'Trending', 'advercio-visual-builder' ), 'query' => array( 'source' => 'trending', 'days' => 7 ) ),
			array( 'type' => 'featured-news', 'title' => __( 'Featured News', 'advercio-visual-builder' ), 'icon' => 'star', 'layout' => 'featured', 'count' => 5, 'query' => array( 'source' => 'sticky' ) ),
			array( 'type' => 'news-grid', 'title' => __( 'News Grid', 'advercio-visual-builder' ), 'icon' => 'home', 'layout' => 'grid', 'count' => 6, 'columns' => 3 ),
			array( 'type' => 'news-list', 'title' => __( 'News List', 'advercio-visual-builder' ), 'icon' => 'menu', 'layout' => 'list', 'count' => 6, 'columns' => 1 ),
			array( 'type' => 'category-section', 'title' => __( 'Category Section', 'advercio-visual-builder' ), 'icon' => 'bookmark', 'layout' => 'featured', 'count' => 5, 'heading' => __( 'Category', 'advercio-visual-builder' ), 'query' => array( 'source' => 'category' ) ),
			array( 'type' => 'news-carousel', 'title' => __( 'News Carousel', 'advercio-visual-builder' ), 'icon' => 'arrow-right', 'layout' => 'carousel', 'count' => 8 ),
			array( 'type' => 'video-news', 'title' => __( 'Video News', 'advercio-visual-builder' ), 'icon' => 'video', 'layout' => 'grid', 'count' => 4, 'columns' => 4, 'heading' => __( 'Videos', 'advercio-visual-builder' ), 'query' => array( 'format' => 'video' ) ),
			array( 'type' => 'photo-news', 'title' => __( 'Photo Gallery News', 'advercio-visual-builder' ), 'icon' => 'camera', 'layout' => 'overlay', 'count' => 4, 'columns' => 4, 'heading' => __( 'In Pictures', 'advercio-visual-builder' ), 'query' => array( 'format' => 'gallery' ) ),
			array( 'type' => 'editors-picks', 'title' => __( 'Editor’s Picks', 'advercio-visual-builder' ), 'icon' => 'bookmark', 'layout' => 'grid', 'count' => 4, 'columns' => 4, 'heading' => __( 'Editor’s Picks', 'advercio-visual-builder' ), 'query' => array( 'source' => 'sticky' ) ),
			array( 'type' => 'most-read', 'title' => __( 'Most Read', 'advercio-visual-builder' ), 'icon' => 'fire', 'layout' => 'compact', 'count' => 5, 'heading' => __( 'Most Read', 'advercio-visual-builder' ), 'query' => array( 'source' => 'popular', 'days' => 30 ) ),
			array( 'type' => 'related-articles', 'title' => __( 'Related Articles', 'advercio-visual-builder' ), 'icon' => 'globe', 'layout' => 'grid', 'count' => 3, 'columns' => 3, 'heading' => __( 'Related Stories', 'advercio-visual-builder' ), 'query' => array( 'source' => 'related', 'excludeCurrent' => true ) ),
			array( 'type' => 'live-updates', 'title' => __( 'Live Updates', 'advercio-visual-builder' ), 'icon' => 'bolt', 'layout' => 'live', 'count' => 10, 'badge' => __( 'Live', 'advercio-visual-builder' ), 'heading' => __( 'Live Updates', 'advercio-visual-builder' ) ),
			array( 'type' => 'special-reports', 'title' => __( 'Special Reports', 'advercio-visual-builder' ), 'icon' => 'shield', 'layout' => 'overlay', 'count' => 3, 'columns' => 3, 'heading' => __( 'Special Reports', 'advercio-visual-builder' ), 'query' => array( 'source' => 'tag' ) ),
			array( 'type' => 'archive-posts', 'title' => __( 'Archive Posts', 'advercio-visual-builder' ), 'icon' => 'menu', 'layout' => 'list', 'count' => 10, 'columns' => 1, 'query' => array( 'source' => 'current' ), 'keywords' => array( 'loop', 'archive', 'category', 'search results' ) ),
		);
	}

	/**
	 * Theme text widgets.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function theme_text_configs(): array {
		return array(
			array( 'type' => 'post-title', 'title' => __( 'Post Title', 'advercio-visual-builder' ), 'tag' => 'post_title', 'html' => 'h1' ),
			array( 'type' => 'post-excerpt', 'title' => __( 'Post Excerpt', 'advercio-visual-builder' ), 'tag' => 'post_excerpt', 'html' => 'p', 'icon' => 'menu' ),
			array( 'type' => 'archive-title', 'title' => __( 'Archive Title', 'advercio-visual-builder' ), 'tag' => 'archive_title', 'html' => 'h1' ),
			array( 'type' => 'archive-description', 'title' => __( 'Archive Description', 'advercio-visual-builder' ), 'tag' => 'archive_description', 'html' => 'p', 'icon' => 'menu' ),
			array( 'type' => 'site-title', 'title' => __( 'Site Title', 'advercio-visual-builder' ), 'tag' => 'site_title', 'html' => 'p', 'link' => true, 'icon' => 'home' ),
			array( 'type' => 'site-tagline', 'title' => __( 'Site Tagline', 'advercio-visual-builder' ), 'tag' => 'site_tagline', 'html' => 'p', 'icon' => 'menu' ),
			array( 'type' => 'search-title', 'title' => __( 'Search Query', 'advercio-visual-builder' ), 'tag' => 'search_query', 'html' => 'h1', 'icon' => 'search' ),
		);
	}
}
