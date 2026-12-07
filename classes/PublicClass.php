<?php
/**
 * Front-end: post type, rendering, shortcode, Elementor integration.
 *
 * @package GazzIT_Simple_Popup_Everywhere
 */

namespace gazzit_simplepopup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end controller.
 */
class PublicClass extends abstractPublic {

	/**
	 * IDs of popups rendered on the current request (via shortcode, widget,
	 * site-wide display or the Pro add-on). Doubles as the dedup registry so
	 * each popup's markup exists in the page only once.
	 *
	 * @var int[]
	 */
	protected $displayed_popup_ids = array();

	/**
	 * Cached result of get_website_popups() for the current request.
	 *
	 * @var \WP_Post[]|null
	 */
	protected $website_popups = null;

	/**
	 * Front-end preview of one popup with its unsaved settings (opened from
	 * the editor's "Preview popup" button), or null.
	 *
	 * @var array|null { id: int, post: \WP_Post, meta: array }
	 */
	protected $preview = null;

	/**
	 * The single instance created during plugin bootstrap. Exposed so other
	 * code (PopupWidget, the Pro add-on) can call show_popup() directly.
	 *
	 * @var self|null
	 */
	protected static $instance;

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct();
		self::$instance = $this;
	}

	/**
	 * Get the bootstrap instance.
	 *
	 * @return self|null
	 */
	public static function get_instance() {
		return self::$instance;
	}

	/**
	 * Register hooks.
	 */
	public function init() {
		add_action( 'init', array( __CLASS__, 'register_content_types' ), 0 );

		add_filter( 'elementor/entity/get_supported_post_types', array( $this, 'add_elementor_cpt_support' ) );
		add_filter( 'elementor/utils/get_public_post_types', array( $this, 'add_cpt_to_elementor_option' ), 10, 1 );
		add_filter( 'elementor/documents/get_types', array( $this, 'register_elementor_document_type' ) );
		add_filter( 'body_class', array( $this, 'addExtraBodyClasses' ) );

		// Keep popups out of search engines and sitemaps; they only exist to
		// be displayed inside other pages.
		add_filter( 'wp_robots', array( $this, 'noindex_single_popup' ) );
		add_filter( 'wp_sitemaps_post_types', array( $this, 'remove_from_sitemaps' ) );
		add_action( 'template_redirect', array( $this, 'redirect_single_popup' ) );
		add_action( 'template_redirect', array( $this, 'maybe_start_preview' ), 0 );

		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets_early' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'elementor_preview_styles' ), 99 );
		add_action( 'wp_footer', array( $this, 'render_close_button_preview' ) );
		add_action( 'wp_footer', array( $this, 'footer_popup' ) );
		add_action( 'wp_footer', array( $this, 'render_preview_bar' ), 100 );
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_popup_links' ), 100 );

		add_shortcode( GAZZIT_POPUP_SHORTCODE, array( $this, 'show_popup_shortcode' ) );

		add_action( 'elementor/elements/categories_registered', array( $this, 'register_elementor_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_elementor_widget' ) );
		add_action( 'elementor/editor/before_enqueue_scripts', array( $this, 'enqueue_elementor_editor_script' ) );
	}

	/**
	 * Register the popup post type. Static so the
	 * activation hook can call it without a second instance.
	 */
	public static function register_content_types() {
		register_post_type(
			GAZZIT_POPUP_POST_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'Simple Popups', 'gazzit-simple-popup-everywhere' ),
					'singular_name'      => __( 'Simple Popup', 'gazzit-simple-popup-everywhere' ),
					'menu_name'          => __( 'Simple Popup', 'gazzit-simple-popup-everywhere' ),
					'add_new'            => __( 'Add Simple Popup', 'gazzit-simple-popup-everywhere' ),
					'add_new_item'       => __( 'Add Simple Popup', 'gazzit-simple-popup-everywhere' ),
					'edit_item'          => __( 'Edit Simple Popup', 'gazzit-simple-popup-everywhere' ),
					'new_item'           => __( 'New Simple Popup', 'gazzit-simple-popup-everywhere' ),
					'view_item'          => __( 'View Simple Popup', 'gazzit-simple-popup-everywhere' ),
					'search_items'       => __( 'Search Simple Popups', 'gazzit-simple-popup-everywhere' ),
					'not_found'          => __( 'No simple popups found', 'gazzit-simple-popup-everywhere' ),
					'not_found_in_trash' => __( 'No simple popups found in Trash', 'gazzit-simple-popup-everywhere' ),
					'all_items'          => __( 'All Simple Popups', 'gazzit-simple-popup-everywhere' ),
				),
				// Not "public": popups are never listed, searched or archived
				// on their own. They stay publicly queryable only because the
				// Elementor editor needs a front-end URL to load its canvas;
				// redirect_single_popup() keeps visitors away from that URL.
				'public'              => false,
				'publicly_queryable'  => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => true,
				'show_in_rest'        => true,
				'exclude_from_search' => true,
				'has_archive'         => false,
				'rewrite'             => array(
					'slug'       => GAZZIT_POPUP_POST_TYPE,
					'with_front' => false,
				),
				'supports'            => array( 'title', 'editor', 'thumbnail', 'elementor', 'custom-fields' ),
				'menu_position'       => 25,
				'menu_icon'           => 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="11" height="9" rx="1.5"/><line x1="5" y1="8" x2="10" y2="8" stroke-width="1.5"/><line x1="5" y1="11" x2="8" y2="11" stroke-width="1.5"/><path d="M16 3l1.5 1.5M17.5 14.5L16 16M13 9h2m-2 9h2" stroke-width="1.5"/></svg>' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Admin menu icons must be base64-encoded data URIs.
			)
		);
	}

	/**
	 * Backward-compatible alias.
	 */
	public function add_post_type() {
		self::register_content_types();
	}

	/**
	 * Only people who can edit a popup may open its standalone URL (the
	 * Elementor editor and post previews need it). Everyone else is sent to
	 * the home page.
	 */
	public function redirect_single_popup() {
		if ( ! is_singular( GAZZIT_POPUP_POST_TYPE ) || $this->isElemetorPreview() || is_preview() ) {
			return;
		}
		if ( current_user_can( 'edit_post', get_queried_object_id() ) ) {
			return;
		}
		wp_safe_redirect( home_url( '/' ), 302 );
		exit;
	}

	/**
	 * Add noindex to the standalone popup URL.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public function noindex_single_popup( $robots ) {
		if ( is_singular( GAZZIT_POPUP_POST_TYPE ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}

	/**
	 * Remove popups from the core XML sitemap.
	 *
	 * @param array $post_types Post type objects keyed by name.
	 * @return array
	 */
	public function remove_from_sitemaps( $post_types ) {
		unset( $post_types[ GAZZIT_POPUP_POST_TYPE ] );
		return $post_types;
	}

	/**
	 * Register (not enqueue) front-end assets. They are only enqueued when a
	 * popup actually renders on the page.
	 */
	public function register_assets() {
		wp_register_style( 'gazzit-simplepopup-public', GAZZIT_POPUP_PLUGIN_URL . 'templates/default/css/public_global.css', array(), GAZZIT_POPUP_VERSION );
		wp_register_script( 'gazzit-simplepopup-public', GAZZIT_POPUP_PLUGIN_URL . 'templates/default/js/public_global.js', array( 'jquery' ), GAZZIT_POPUP_VERSION, true );
	}

	/**
	 * Enqueue the stylesheet in <head> when we already know the page will
	 * show a popup. Popups render in the content or the footer; a stylesheet
	 * that is only enqueued then prints at the bottom of the page, which CSS
	 * optimizers (combine/minify/defer) often skip or reorder.
	 */
	public function enqueue_assets_early() {
		if ( is_admin() || $this->isElemetorPreview() || ! $this->page_has_popups() ) {
			return;
		}
		wp_enqueue_style( 'gazzit-simplepopup-public' );
	}

	/**
	 * Whether the current front-end page will (probably) show a popup:
	 * a preview, a site-wide popup, or the shortcode / Elementor widget in
	 * the main content. Other sources (e.g. the Pro add-on) can say so with
	 * the 'gazzit_simplepopup_page_has_popups' filter.
	 *
	 * @return bool
	 */
	public function page_has_popups() {
		$has = (bool) $this->preview;

		if ( ! $has ) {
			foreach ( $this->get_website_popups() as $post ) {
				if ( gazzit_simplepopupShouldDisplay( $post->ID ) ) {
					$has = true;
					break;
				}
			}
		}

		if ( ! $has && is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				if ( has_shortcode( (string) $post->post_content, GAZZIT_POPUP_SHORTCODE ) ) {
					$has = true;
				} else {
					$data = (string) get_post_meta( $post->ID, '_elementor_data', true );
					$has  = '' !== $data && ( false !== strpos( $data, 'gazzit_simplepopup_widget' ) || false !== strpos( $data, '[' . GAZZIT_POPUP_SHORTCODE ) );
				}
			}
		}

		/**
		 * Filters whether the current page shows a popup, so the stylesheet
		 * is loaded in <head>.
		 *
		 * @param bool $has Whether the page shows a popup.
		 */
		return (bool) apply_filters( 'gazzit_simplepopup_page_has_popups', $has );
	}

	/**
	 * Enqueue front-end assets (safe to call repeatedly and late).
	 */
	public function loadAssets() {
		if ( ! wp_style_is( 'gazzit-simplepopup-public', 'registered' ) ) {
			$this->register_assets();
		}
		wp_enqueue_style( 'gazzit-simplepopup-public' );
		wp_enqueue_script( 'gazzit-simplepopup-public' );
	}

	/**
	 * Loads a small script that only runs inside the Elementor EDITOR itself
	 * (the parent window, not the preview iframe) - see elementor-editor.js.
	 */
	public function enqueue_elementor_editor_script() {
		wp_enqueue_script(
			'gazzit-simplepopup-elementor-editor',
			GAZZIT_POPUP_PLUGIN_URL . 'templates/default/js/elementor-editor.js',
			array( 'jquery', 'elementor-editor' ),
			GAZZIT_POPUP_VERSION,
			true
		);
	}

	/**
	 * Use Elementor's page document type for popups.
	 *
	 * @param array $document_types Document types.
	 * @return array
	 */
	public function register_elementor_document_type( $document_types ) {
		if ( is_array( $document_types ) && class_exists( '\Elementor\Core\DocumentTypes\Page' ) ) {
			$document_types[ GAZZIT_POPUP_POST_TYPE ] = \Elementor\Core\DocumentTypes\Page::get_class_full_name();
		}
		return $document_types;
	}

	/**
	 * Enable Elementor for the popup post type.
	 *
	 * @param array $post_types Post types.
	 * @return array
	 */
	public function add_elementor_cpt_support( $post_types ) {
		if ( ! is_array( $post_types ) ) {
			$post_types = array();
		}
		if ( ! in_array( GAZZIT_POPUP_POST_TYPE, $post_types, true ) ) {
			$post_types[] = GAZZIT_POPUP_POST_TYPE;
		}
		return $post_types;
	}

	/**
	 * Make the popup post type selectable in Elementor's post type option.
	 *
	 * @param array $value Post types.
	 * @return array
	 */
	public function add_cpt_to_elementor_option( $value ) {
		if ( ! is_array( $value ) ) {
			$value = array( 'page', 'post' );
		}
		if ( ! in_array( GAZZIT_POPUP_POST_TYPE, $value, true ) ) {
			$value[] = GAZZIT_POPUP_POST_TYPE;
		}
		return $value;
	}

	/**
	 * Canvas styling while a popup is edited in Elementor, so the editing
	 * area looks like the popup box.
	 */
	public function elementor_preview_styles() {
		if ( ! $this->isElemetorPreview() ) {
			return;
		}

		wp_register_style( 'gazzit-simplepopup-elementor-preview', false, array(), GAZZIT_POPUP_VERSION );
		wp_enqueue_style( 'gazzit-simplepopup-elementor-preview' );

		$post_id = get_the_ID();
		if ( ! $post_id || GAZZIT_POPUP_POST_TYPE !== get_post_type( $post_id ) || ! class_exists( '\Elementor\Core\Settings\Manager' ) ) {
			return;
		}

		$model   = \Elementor\Core\Settings\Manager::get_settings_managers( 'page' )->get_model( $post_id );
		$curtain = $model->get_settings( 'gazzit_simplepopup_background_curtain' );
		$bg      = $model->get_settings( 'gazzit_simplepopup_background' );
		$width   = $model->get_settings( 'gazzit_simplepopup_width' );
		$width   = ( is_array( $width ) && isset( $width['size'] ) && '' !== $width['size'] ) ? floatval( $width['size'] ) . ( isset( $width['unit'] ) && '%' === $width['unit'] ? '%' : 'px' ) : '600px';
		$curtain = $curtain ? $curtain : 'rgba(0,0,0,0.5)';
		$bg      = $bg ? $bg : '#ffffff';

		$css  = '.gazzit_simplepopup_elementor_preview{background-color:' . esc_attr( $curtain ) . ';}';
		$css .= '.gazzit_simplepopup_elementor_preview div.elementor-edit-area{z-index:101;min-height:25%;top:15%;left:50%;transform:translate(-50%,0);position:fixed;border:1px #ccc solid;border-radius:5px;max-width:calc(100vw - 32px);';
		$css .= 'background-color:' . esc_attr( $bg ) . ';width:' . esc_attr( $width ) . ';}';

		wp_add_inline_style( 'gazzit-simplepopup-elementor-preview', $css );
	}

	/**
	 * While editing a popup directly in Elementor, inject a preview-only
	 * close button into the canvas so it can be seen and styled. Every
	 * text/icon variant is pre-rendered but hidden; switching between them is
	 * handled with CSS classes (see elementor-editor.js and
	 * window.gazzitSimplePopupUpdateClosePreview() in public_global.js).
	 */
	public function render_close_button_preview() {
		if ( ! $this->isElemetorPreview() ) {
			return;
		}

		$post_id = get_the_ID();
		if ( ! $post_id || GAZZIT_POPUP_POST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		$close_type     = get_post_meta( $post_id, 'settings_gazzit_simplepopup_close_type', true );
		$close_type     = $close_type ? $close_type : 'text';
		$close_text     = get_post_meta( $post_id, 'settings_gazzit_simplepopup_close_text', true );
		$close_text     = $close_text ? $close_text : __( 'Close', 'gazzit-simple-popup-everywhere' );
		$close_icon     = get_post_meta( $post_id, 'settings_gazzit_simplepopup_close_icon', true );
		$close_position = get_post_meta( $post_id, 'settings_gazzit_simplepopup_close_position', true );
		$close_position = 'left' === $close_position ? 'left' : 'right';

		$icons      = gazzit_simplepopupGetCloseIcons();
		$icon_class = ( 'icon' === $close_type && $close_icon && isset( $icons[ $close_icon ] ) ) ? ' gsp-icon-' . sanitize_html_class( $close_icon ) : '';

		$css = '.gazzit-simplepopup-close-preview{position:absolute;top:10px;right:var(--gsp-close-h,10px);z-index:999999;display:inline-flex;align-items:center;justify-content:center;min-width:26px;height:26px;padding:0 10px;box-sizing:border-box;border-radius:5px;background:transparent;color:#000;font-family:sans-serif;font-size:13px;font-weight:500;line-height:1;pointer-events:none;transition:background-color .15s ease,color .15s ease;}'
			. '.gazzit-simplepopup-close-preview[data-close-position="left"]{right:auto;left:var(--gsp-close-h,10px);}'
			. '.gazzit-simplepopup-close-preview .gsp-close-text{display:none;}'
			. '.gazzit-simplepopup-close-preview[data-close-type="text"] .gsp-close-text{display:inline;}'
			. '.gazzit-simplepopup-close-preview .gsp-close-icon{display:none;}'
			. '.gazzit-simplepopup-close-preview .gsp-close-icon svg{display:block;width:1.1em;height:1.1em;}';
		// Generated per icon since the icon set is filterable.
		foreach ( array_keys( $icons ) as $slug ) {
			$safe_slug = sanitize_html_class( $slug );
			$css      .= ".gazzit-simplepopup-close-preview.gsp-icon-{$safe_slug} .gsp-close-icon[data-icon=\"{$safe_slug}\"]{display:inline-flex;}";
		}
		echo gazzit_simplepopupInlineCss( $css ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS is stripped of tags in the helper.
		?>
		<div class="gazzit-simplepopup-close-preview<?php echo esc_attr( $icon_class ); ?>" data-close-type="<?php echo esc_attr( $close_type ); ?>" data-close-position="<?php echo esc_attr( $close_position ); ?>">
			<span class="gsp-close-text" data-default-text="<?php esc_attr_e( 'Close', 'gazzit-simple-popup-everywhere' ); ?>"><?php echo esc_html( $close_text ); ?></span>
			<?php foreach ( $icons as $slug => $icon ) : ?>
				<span class="gsp-close-icon" data-icon="<?php echo esc_attr( $slug ); ?>"><?php echo gazzit_simplepopupKsesSvg( $icon['svg'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped with wp_kses() in the helper. ?></span>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Body classes for the popup's own (editor) page.
	 *
	 * @param array $classes Body classes.
	 * @return array
	 */
	public function addExtraBodyClasses( $classes ) {
		if ( is_singular( GAZZIT_POPUP_POST_TYPE ) ) {
			$classes[] = 'gazzit-simplepopup';
			if ( $this->isElemetorPreview() ) {
				$classes[] = 'gazzit_simplepopup_elementor_preview';
			}
		}
		return $classes;
	}

	/**
	 * Shortcode callback for [gazzit-simplepopup]. Only renders on singular
	 * views: many themes print full post content on archive/blog listings,
	 * which would otherwise fire the popup once per listed post. The
	 * Elementor widget calls show_popup() directly and is not affected.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function show_popup_shortcode( $atts ) {
		if ( ! is_singular() ) {
			return '';
		}
		return $this->show_popup( $atts );
	}

	/**
	 * Render a single popup. Accepts optional per-placement overrides that
	 * apply only to this render and never modify the popup's saved settings.
	 * An empty override means "use whatever is saved on the popup".
	 *
	 * @param array $atts {
	 *     @type int    $id           Popup post ID. Required.
	 *     @type string $delay        Optional override, in seconds.
	 *     @type string $splash_close Optional override, '1' or '0'.
	 *     @type string $class        Optional override, a CSS class.
	 *     @type string $auto_show    Render-only: '0' suppresses auto-show.
	 * }
	 * @return string
	 */
	public function show_popup( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'           => 0,
				'delay'        => '',
				'splash_close' => '',
				'class'        => '',
				'auto_show'    => '',
			),
			$atts,
			GAZZIT_POPUP_SHORTCODE
		);

		$post_id = absint( $atts['id'] );
		if ( ! $post_id || isset( $this->displayed_popup_ids[ $post_id ] ) ) {
			return '';
		}
		// While previewing one popup, only that popup is shown (in the footer).
		if ( $this->preview ) {
			return '';
		}

		$post = get_post( $post_id );
		if ( ! $post || GAZZIT_POPUP_POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			// Editors may preview unpublished popups inside the Elementor editor.
			if ( ! $post || GAZZIT_POPUP_POST_TYPE !== $post->post_type || ! $this->isElemetorPreview() || ! current_user_can( 'edit_post', $post_id ) ) {
				return '';
			}
		}

		// Display conditions are skipped while editing in Elementor so the
		// popup can still be styled outside its schedule, etc.
		if ( ! $this->isElemetorPreview() && ! gazzit_simplepopupShouldDisplay( $post_id ) ) {
			return '';
		}

		$overrides = array(
			'delay'        => '' !== (string) $atts['delay'] ? (string) absint( $atts['delay'] ) : '',
			'splash_close' => '' !== (string) $atts['splash_close'] ? (string) absint( $atts['splash_close'] ) : '',
			'class'        => '' !== (string) $atts['class'] ? sanitize_html_class( $atts['class'] ) : '',
			'auto_show'    => '' !== (string) $atts['auto_show'] ? (string) absint( $atts['auto_show'] ) : '',
		);

		return $this->render_popup( $post, $overrides );
	}

	/**
	 * Render the popup template. Registers the popup as displayed BEFORE
	 * rendering, so a popup whose content contains its own shortcode can't
	 * recurse.
	 *
	 * @param \WP_Post $post      Popup post.
	 * @param array    $overrides Per-placement overrides.
	 * @return string
	 */
	protected function render_popup( $post, $overrides = array() ) {
		$this->displayed_popup_ids[ $post->ID ] = $post->ID;
		$this->loadAssets();

		$view            = new View();
		$view->post      = $post;
		$view->overrides = $overrides;

		return $view->render( 'popup.tpl.php' );
	}

	/**
	 * Popups configured to appear site-wide (position = website).
	 *
	 * @return \WP_Post[]
	 */
	protected function get_website_popups() {
		if ( null !== $this->website_popups ) {
			return $this->website_popups;
		}

		$query = new \WP_Query(
			array(
				'post_type'              => GAZZIT_POPUP_POST_TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => 100,
				'orderby'                => 'date',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Small, indexed lookup on our own post type.
					array(
						'key'   => 'settings_gazzit_simplepopup_position',
						'value' => 'website',
					),
				),
			)
		);

		$this->website_popups = $query->posts;
		return $this->website_popups;
	}

	/**
	 * Output site-wide popups in the footer.
	 */
	public function footer_popup() {
		if ( $this->isElemetorPreview() ) {
			return;
		}

		if ( $this->preview ) {
			// Shown right away, every time, whatever its display settings.
			echo $this->render_popup( $this->preview['post'], array( 'delay' => '0' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Template output is escaped inside popup.tpl.php.
			return;
		}

		foreach ( $this->get_website_popups() as $post ) {
			if ( isset( $this->displayed_popup_ids[ $post->ID ] ) || ! gazzit_simplepopupShouldDisplay( $post->ID ) ) {
				continue;
			}
			// Site-wide popups always use their own saved settings.
			echo $this->render_popup( $post, array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Template output is escaped inside popup.tpl.php.
		}
	}

	/**
	 * Transient key for a preview link token.
	 *
	 * @param string $token Token.
	 * @return string
	 */
	public static function preview_key( $token ) {
		return 'gazzit_simplepopup_preview_' . $token;
	}

	/**
	 * "Preview popup" from the editor: the editor stores the popup ID and
	 * the current (possibly unsaved) settings under a random token (see
	 * EditorPreview::ajax_preview()) and opens home_url( '?gsp_preview=TOKEN' ).
	 * The link only works for the user who created it, for 15 minutes, and
	 * only while they can edit the popup. The popup's content comes from the
	 * post itself or, for a published popup, from the editor's newer
	 * autosave.
	 */
	public function maybe_start_preview() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A random, user-bound, short-lived token replaces the nonce (checked below).
		$token = isset( $_GET['gsp_preview'] ) ? sanitize_key( wp_unslash( $_GET['gsp_preview'] ) ) : '';
		if ( '' === $token || ! is_user_logged_in() ) {
			return;
		}
		$data = get_transient( self::preview_key( $token ) );
		if ( ! is_array( $data ) || empty( $data['id'] ) || (int) $data['user'] !== get_current_user_id() ) {
			return;
		}
		$popup_id = absint( $data['id'] );
		if ( ! current_user_can( 'edit_post', $popup_id ) ) {
			return;
		}

		$post = get_post( $popup_id );
		if ( ! $post || GAZZIT_POPUP_POST_TYPE !== $post->post_type ) {
			return;
		}

		$autosave = wp_get_post_autosave( $popup_id, get_current_user_id() );
		if ( $autosave && 'publish' === $post->post_status && mysql2date( 'U', $autosave->post_modified_gmt, false ) > mysql2date( 'U', $post->post_modified_gmt, false ) ) {
			$post               = clone $post;
			$post->post_content = $autosave->post_content;
			$post->post_title   = $autosave->post_title;
		}

		// Already sanitized with AdminClass::settings_from_request() when stored.
		$meta = isset( $data['meta'] ) && is_array( $data['meta'] ) ? $data['meta'] : array();
		// Always show the preview, also when it was already "seen" once.
		$meta['settings_gazzit_simplepopup_show_frequency'] = 'always';

		$this->preview = array(
			'id'   => $popup_id,
			'post' => $post,
			'meta' => $meta,
		);

		add_filter( 'get_post_metadata', array( $this, 'preview_meta' ), 10, 4 );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			// Common signal for page-cache plugins: never cache this response.
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard constant read by caching plugins.
		}
		nocache_headers();
	}

	/**
	 * Serve the previewed (unsaved) settings instead of the saved ones.
	 *
	 * @param mixed  $value     Short-circuit value.
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 * @param bool   $single    Single value requested.
	 * @return mixed
	 */
	public function preview_meta( $value, $object_id, $meta_key, $single ) {
		if ( ! $this->preview || (int) $object_id !== $this->preview['id'] || ! array_key_exists( $meta_key, $this->preview['meta'] ) ) {
			return $value;
		}
		$meta = $this->preview['meta'][ $meta_key ];
		return $single ? array( $meta ) : ( '' === $meta ? array() : array( $meta ) );
	}

	/**
	 * Small bar on the preview page: what this is, and a button to show the
	 * popup again after closing it.
	 */
	public function render_preview_bar() {
		if ( ! $this->preview ) {
			return;
		}
		$css = '.gazzit-simplepopup-preview-bar{position:fixed;left:16px;bottom:16px;z-index:100000;display:flex;align-items:center;gap:10px;padding:8px 10px 8px 14px;border-radius:999px;background:#1e1e1e;color:#fff;font:13px/1.4 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;box-shadow:0 6px 20px rgba(0,0,0,.25);}'
			. '.gazzit-simplepopup-preview-bar button{border:0;border-radius:999px;padding:6px 12px;background:#fff;color:#1e1e1e;font:inherit;font-weight:600;cursor:pointer;}';
		echo gazzit_simplepopupInlineCss( $css ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS stripped of tags in the helper.
		?>
		<div class="gazzit-simplepopup-preview-bar" role="status">
			<span><?php esc_html_e( 'Popup preview - only you can see this.', 'gazzit-simple-popup-everywhere' ); ?></span>
			<button type="button" onclick="window.gazzitSimplePopupShow && window.gazzitSimplePopupShow(<?php echo absint( $this->preview['id'] ); ?>);"><?php esc_html_e( 'Show again', 'gazzit-simple-popup-everywhere' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Admin bar submenu linking to the editor of every popup shown on the
	 * current front-end page.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar Admin bar.
	 */
	public function add_admin_bar_popup_links( $wp_admin_bar ) {
		if ( is_admin() || ! is_admin_bar_showing() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		// The admin bar renders before footer_popup() runs, so site-wide
		// popups are looked up directly.
		$ids = $this->displayed_popup_ids;
		foreach ( $this->get_website_popups() as $post ) {
			$ids[ $post->ID ] = $post->ID;
		}

		$nodes = array();
		foreach ( $ids as $popup_id ) {
			if ( ! current_user_can( 'edit_post', $popup_id ) ) {
				continue;
			}
			$post     = get_post( $popup_id );
			$edit_url = $post ? $this->get_popup_edit_url( $popup_id ) : '';
			if ( ! $edit_url ) {
				continue;
			}
			$title = '' !== $post->post_title ? $post->post_title : sprintf(
				/* translators: %d: popup ID */
				__( 'Popup #%d', 'gazzit-simple-popup-everywhere' ),
				$popup_id
			);
			$nodes[] = array(
				'id'     => 'gazzit-simplepopup-edit-' . $popup_id,
				'parent' => 'gazzit-simplepopup-edit',
				'title'  => esc_html( $title ),
				'href'   => esc_url( $edit_url ),
			);
		}

		if ( empty( $nodes ) ) {
			return;
		}

		$wp_admin_bar->add_node(
			array(
				'id'    => 'gazzit-simplepopup-edit',
				'title' => $this->get_admin_bar_icon_svg() . esc_html__( 'Edit Simple Popups', 'gazzit-simple-popup-everywhere' ),
				'href'  => false,
			)
		);
		foreach ( $nodes as $node ) {
			$wp_admin_bar->add_node( $node );
		}
	}

	/**
	 * The plugin icon as inline SVG (inherits the admin bar text color).
	 *
	 * @return string
	 */
	protected function get_admin_bar_icon_svg() {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width:18px;height:18px;vertical-align:text-bottom;margin-right:4px;"><rect x="2" y="5" width="11" height="9" rx="1.5"></rect><line x1="5" y1="8" x2="10" y2="8" stroke-width="1.5"></line><line x1="5" y1="11" x2="8" y2="11" stroke-width="1.5"></line><path d="M16 3l1.5 1.5M17.5 14.5L16 16M13 9h2m-2 9h2" stroke-width="1.5"></path></svg>';
	}

	/**
	 * Register a dedicated Elementor element category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elements manager.
	 */
	public function register_elementor_category( $elements_manager ) {
		$elements_manager->add_category(
			'gazzit-simplepopup',
			array(
				'title' => esc_html__( 'Simple Popups', 'gazzit-simple-popup-everywhere' ),
				'icon'  => 'eicon-lightbox',
			)
		);
	}

	/**
	 * Register the "Simple Popup" Elementor widget. Loaded lazily because it
	 * extends \Elementor\Widget_Base.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
	 */
	public function register_elementor_widget( $widgets_manager ) {
		require_once GAZZIT_POPUP_CLASSES_DIR . 'PopupWidget.php';
		$widgets_manager->register( new PopupWidget() );
	}

	/**
	 * Edit URL for a popup: Elementor editor if built with Elementor,
	 * otherwise the standard editor.
	 *
	 * @param int $popup_id Popup ID.
	 * @return string
	 */
	protected function get_popup_edit_url( $popup_id ) {
		if ( gazzit_simplepopupIsBuiltWithElementor( $popup_id ) ) {
			return \Elementor\Plugin::$instance->documents->get( $popup_id )->get_edit_url();
		}
		return (string) get_edit_post_link( $popup_id, 'raw' );
	}
}
