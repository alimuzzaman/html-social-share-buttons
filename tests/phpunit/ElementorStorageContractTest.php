<?php

namespace Elementor {
	class Plugin {
		public static $instance;
	}

	class Controls_Manager {
		const TAB_CONTENT = 'content';
		const TAB_STYLE = 'style';
		const TEXT = 'text';
		const SELECT = 'select';
		const SELECT2 = 'select2';
		const SWITCHER = 'switcher';
		const TEXTAREA = 'textarea';
		const REPEATER = 'repeater';
		const RAW_HTML = 'raw_html';
		const HIDDEN = 'hidden';
	}

	class Repeater {
		private $contractControls = array();

		public function add_control( $id, array $definition ) {
			$this->contractControls[ $id ] = array( 'name' => $id ) + $definition;
		}

		public function get_controls() {
			return $this->contractControls;
		}
	}

	class Widget_Base {
		private $contractSettings = array();
		private $contractControls = array();

		public function __construct( array $data = array(), array $args = array() ) {
			$this->contractSettings = isset( $data['settings'] ) && is_array( $data['settings'] )
				? $data['settings']
				: array();
		}

		protected function start_controls_section( $id, array $definition ) {
			$this->contractControls[ $id ] = array(
				'definition' => $definition,
				'controls'   => array(),
			);
		}

		protected function add_control( $id, array $definition ) {
			$sections = array_keys( $this->contractControls );
			$section = end( $sections );
			$this->contractControls[ $section ]['controls'][ $id ] = $definition;
		}

		protected function end_controls_section() {
		}

		protected function get_settings_for_display() {
			return $this->contractSettings;
		}

		public function contractControls() {
			$this->register_controls();

			return $this->contractControls;
		}

		public function contractRender( array $settings ) {
			$this->contractSettings = $settings;
			ob_start();
			$this->render();

			return (string) ob_get_clean();
		}

		public function contractRenderStoredData() {
			ob_start();
			$this->render();

			return (string) ob_get_clean();
		}
	}
}

namespace {
	final class ElementorStorageContractTest extends WP_UnitTestCase {
		private $contract;
		private $widget;
		private $originalOptions;

		protected function setUp(): void {
			parent::setUp();
			$this->originalOptions = get_option( 'zm_shbt_fld', null );
			delete_option( 'zm_shbt_fld' );
			$storage = json_decode(
				(string) file_get_contents( dirname( __DIR__ ) . '/fixtures/builder-storage-baseline.json' ),
				true
			);
			$this->contract = $storage['elementor'];
			$manager = new class() {
				public $widgets = array();

				public function register( $widget ) {
					$this->widgets[ $widget->get_name() ] = $widget;
				}
			};

			\Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi::plugin()
				->elementor()
				->registerWidget( $manager );
			$this->assertSame( array( 'zm_social_share', 'hssb_share_quote', 'hssb_profile_links' ), array_keys( $manager->widgets ) );
			$this->widget = $manager->widgets[ $this->contract['widget_name'] ];
		}

		protected function tearDown(): void {
			\Elementor\Plugin::$instance = null;
			if ( null === $this->originalOptions ) {
				delete_option( 'zm_shbt_fld' );
			} else {
				update_option( 'zm_shbt_fld', $this->originalOptions );
			}
			parent::tearDown();
		}

		public function testElementorWidgetIdentityAndStoredDocumentShapeRemainStable(): void {
			$this->assertInstanceOf(
				\Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Elementor\ElementorShareWidget::class,
				$this->widget
			);
			$this->assertSame( $this->contract['widget_name'], $this->widget->get_name() );
			$this->assertSame( 'eicon-share', $this->widget->get_icon() );
			$this->assertSame( array( 'general' ), $this->widget->get_categories() );
			$this->assertSame(
				$this->contract['settings'],
				$this->contract['document_element']['settings']
			);
			$this->assertSame(
				$this->contract['widget_name'],
				$this->contract['document_element']['widgetType']
			);
		}

		public function testElementorControlsPreserveNamesTypesAndDefaults(): void {
			$controls = $this->widget->contractControls();
			$fields = $controls['content_section']['controls'];

		$this->assertSame( array( 'title', 'show_title', 'iconset', 'iconset_type', 'icons', 'profile_links_mode' ), array_keys( $fields ) );
			$this->assertSame( \Elementor\Controls_Manager::TEXT, $fields['title']['type'] );
			$this->assertSame( array( \Elementor\Controls_Manager::SWITCHER, 'yes', '' ), array( $fields['show_title']['type'], $fields['show_title']['return_value'], $fields['show_title']['default'] ) );
			$this->assertSame( \Elementor\Controls_Manager::SELECT, $fields['iconset']['type'] );
			$this->assertSame( 'inherit', $fields['iconset']['default'] );
			$this->assertArrayHasKey( 'bootstrap-solid', $fields['iconset']['options'] );
			$this->assertSame( 'Default (legacy)', $fields['iconset']['options']['default'] );
			$this->assertSame( \Elementor\Controls_Manager::SELECT, $fields['iconset_type']['type'] );
			$this->assertSame( 'square', $fields['iconset_type']['default'] );
			$this->assertSame( \Elementor\Controls_Manager::SELECT2, $fields['icons']['type'] );
			$this->assertTrue( $fields['icons']['multiple'] );
		$this->assertSame(
			array( 'facebook', 'x', 'linkedin', 'pinterest', 'mail' ),
			$fields['icons']['default']
		);
		// Instagram and the others without a share address are only profile links.
		$this->assertEqualsCanonicalizing(
			\Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi::plugin()->networks()->ids(),
			array_keys( $fields['icons']['options'] )
		);
		$this->assertSame( \Elementor\Controls_Manager::SELECT, $fields['profile_links_mode']['type'] );
		$this->assertSame( 'inherit', $fields['profile_links_mode']['default'] );
		}

		public function testElementorEditorLoadsSelectedLegacyOptionGuard(): void {
			\Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi::plugin()
				->elementor()
				->enqueueEditorAssets();
			$handle = 'hssb-elementor-editor';
			$script = wp_scripts()->registered[ $handle ];

			$this->assertContains( 'jquery', $script->deps );
			$this->assertContains( 'elementor-editor', $script->deps );
			$this->assertStringContainsString( '"elementorWidget":"zm_social_share"', $script->extra['data'] );
			$this->assertStringContainsString( '"legacyIconsets":{"default":', $script->extra['data'] );
		}

		public function testStoredElementorSettingsRenderThroughTheCanonicalWidget(): void {
			$output = $this->widget->contractRender( $this->contract['settings'] );

			$this->assertStringNotContainsString( 'hssb-heading', $output );
			$this->assertMatchesRegularExpression( '/class=[\'"]zmshbt in_elementor flat circle[\'"]/', $output );
			$this->assertMatchesRegularExpression( '/class=[\'"]facebook[\'"]/', $output );
			$this->assertMatchesRegularExpression( '/class=[\'"]twitter[\'"]/', $output );
		}

		/**
		 * The switch is new. Elementor stores nothing for it until somebody turns it on.
		 */
		public function testAnElementShowsItsTitleOnlyWhenTheSwitchIsOn(): void {
			$settings = array( 'title' => 'Fish & chips', 'icons' => array( 'x' ), 'iconset' => 'flat' );
			$plain = $this->widget->contractRender( $settings );
			$this->assertMatchesRegularExpression( '/^<div class=[\'"]zmshbt in_elementor flat /', $plain );
			foreach ( array( '', 'no', true, '1', null, array( 'yes' ) ) as $word ) {
				$this->assertSame( $plain, $this->widget->contractRender( $settings + array( 'show_title' => $word ) ), wp_json_encode( $word ) );
			}
			// WordPress 7.2 writes the quotes of an attribute anew.
			$titled = str_replace( "'hssb-heading'", '"hssb-heading"', $this->widget->contractRender( $settings + array( 'show_title' => 'yes' ) ) );
			$this->assertSame( '<h3 class="hssb-heading">Fish &amp; chips</h3>' . $plain, $titled );
			update_option( 'zm_shbt_fld', array( 'heading_tag' => 'p' ) );
			$this->assertStringStartsWith( '<p class="hssb-heading">Fish &amp; chips</p><div ', str_replace( "'", '"', $this->widget->contractRender( $settings + array( 'show_title' => 'yes' ) ) ) );
			delete_option( 'zm_shbt_fld' );
			$this->assertSame( $plain, $this->widget->contractRender( array( 'title' => '', 'show_title' => 'yes' ) + $settings ) );
		}

		public function testElementorStyleRehydrationUsesTheConfiguredCanonicalDependencies(): void {
			$class = get_class( $this->widget );
			$rehydrated = new $class( $this->contract['document_element'], array() );
			$output = $rehydrated->contractRenderStoredData();

			$this->assertSame( $this->contract['widget_name'], $rehydrated->get_name() );
			$this->assertMatchesRegularExpression( '/class=[\'"]zmshbt in_elementor flat circle[\'"]/', $output );
			$this->assertMatchesRegularExpression( '/class=[\'"]facebook[\'"]/', $output );
		}

		public function testElementorDeclaresRegisteredIconPackStylesWithoutRendering(): void {
			$handles = $this->widget->get_style_depends();

			$this->assertContains( 'social-share-default', $handles );
			$this->assertContains( 'social-share-flat', $handles );
			$this->assertTrue( wp_style_is( 'social-share-default', 'registered' ) );
			$this->assertTrue( wp_style_is( 'social-share-flat', 'registered' ) );
		}

		/**
		 * Elementor stores this list with the page and loads it in the head.
		 */
		public function testASavedElementNamesTheStylesItNeedsAndNoOthers(): void {
			$class = get_class( $this->widget );
			$site = array( 'hssb-site-icon-set', 'hssb-site-appearance' );
			$inherit = array_fill_keys( array( 'iconset', 'size', 'color', 'labels', 'alignment' ), 'inherit' );
			$elements = array(
				'nothing chosen'       => array( array(), $site ),
				'everything inherited' => array( $inherit, $site ),
				'own icon set'         => array( array( 'iconset' => 'flat' ), array( 'social-share-flat', 'hssb-site-appearance' ) ),
				'icon set that left'   => array( array( 'iconset' => 'gone' ), $site ),
				'own size'             => array( array( 'size' => 'large' ), array_merge( $site, array( 'hssb-button-appearance' ) ) ),
				'own alignment'        => array( array( 'alignment' => 'center' ), array_merge( $site, array( 'hssb-button-appearance' ) ) ),
				'own usual look'       => array( array( 'size' => 'default', 'color' => 'brand', 'labels' => 'hide' ), $site ),
				'share button'         => array( array( 'icons' => array( 'facebook', 'native' ) ), array_merge( $site, array( 'social-share-hssb-native-share' ) ) ),
				'malformed'            => array( array( 'iconset' => array( 'flat' ), 'icons' => 'native', 'size' => array( 'large' ) ), $site ),
				'no network'           => array( array( 'icons' => array() ), array() ),
				'networks that left'   => array( array( 'icons' => array( 'gone' ) ), array() ),
			);
			$options = array(
				'usual'              => array( array(), array() ),
				'other look'         => array( array( 'iconset' => 'tabler-outline', 'button_appearance' => 'framed' ), array( 'hssb-button-appearance' ) ),
				'share button'       => array( array( 'iconset' => 'flat', 'show_labels' => '1', 'icons' => array( 'native' => '1' ) ), array( 'hssb-button-appearance' ) ),
				'icon set that left' => array( array( 'iconset' => 'gone' ), array() ),
			);
			foreach ( $options as $site => list( $settings, $look ) ) {
				update_option( 'zm_shbt_fld', $settings );
				// A visitor's request registers the styles once, with the settings of that moment.
				wp_deregister_style( 'hssb-site-icon-set' );
				wp_deregister_style( 'hssb-site-appearance' );
				$plugin = \Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi::plugin();
				$plugin->elementor()->registerWidget( new class() { public function register() {} } );
				$this->assertSame( $look, wp_styles()->registered['hssb-site-appearance']->deps, $site );
				foreach ( $elements as $name => list( $chosen, $expected ) ) {
					hssb_test_start_page_view();
					$element = new $class( array( 'settings' => $chosen ) + $this->contract['document_element'], array() );
					$handles = $element->get_style_depends();
					$this->assertSame( $expected, $handles, "{$site}, {$name}" );

					$loaded = array();
					foreach ( $handles as $handle ) {
						$style = wp_styles()->registered[ $handle ];
						$loaded = array_merge( $loaded, $style->src ? array( $handle ) : $style->deps );
					}
					$this->assertSame( array(), array_filter( $loaded, static function ( $handle ) { return ! wp_styles()->registered[ $handle ]->src; } ) );
					$element->contractRenderStoredData();
					foreach ( array_keys( $plugin->frontend()->assets()->stylesheets() ) as $id ) {
						$this->assertContains( 'hssb-button-appearance' === $id ? $id : 'social-share-' . $id, $loaded, "{$site}, {$name}" );
					}
				}
			}
			$this->assertSame( array( 'social-share-default' ), wp_styles()->registered['hssb-site-icon-set']->deps );
			wp_deregister_style( 'hssb-site-icon-set' );
			wp_deregister_style( 'hssb-site-appearance' );
			hssb_test_start_page_view();
		}

		public function testElementorEditorPreviewIncludesTheRenderedIconRules(): void {
			\Elementor\Plugin::$instance = (object) array(
				'editor' => new class() {
					public function is_edit_mode() {
						return true;
					}
				},
			);

			$output = $this->widget->contractRender( $this->contract['settings'] );

			$this->assertStringContainsString( '<style>', $output );
			$this->assertStringContainsString( '.zmshbt.flat.circle .facebook', $output );
			$this->assertStringContainsString( 'Facebook.png', $output );
		}

		public function testElementorStyleTabOffersTheChoicesOfOneElement(): void {
			$section = $this->widget->contractControls()['style_section'];

			$this->assertSame( \Elementor\Controls_Manager::TAB_STYLE, $section['definition']['tab'] );
			$this->assertSame( array( 'size', 'color', 'labels', 'alignment' ), array_keys( $section['controls'] ) );
			foreach ( array( 'size' => 'large', 'color' => 'mono', 'labels' => 'show', 'alignment' => 'center' ) as $name => $word ) {
				$field = $section['controls'][ $name ];
				$this->assertSame( array( \Elementor\Controls_Manager::SELECT, 'inherit' ), array( $field['type'], $field['default'] ) );
				$this->assertArrayHasKey( $word, $field['options'] );
			}

			$chosen = $this->widget->contractRender( $this->contract['settings'] + array( 'size' => 'large', 'color' => 'mono', 'labels' => 'show', 'alignment' => 'center' ) );
			$this->assertMatchesRegularExpression( '/class=[\'"]zmshbt in_elementor flat circle hssb-size--large hssb-color--mono hssb-labels hssb-align--center[\'"]/', $chosen );
			$inherited = $this->widget->contractRender( $this->contract['settings'] + array( 'size' => 'inherit', 'color' => 'inherit', 'labels' => 'inherit', 'alignment' => 'inherit' ) );
			$this->assertMatchesRegularExpression( '/class=[\'"]zmshbt in_elementor flat circle[\'"]/', $inherited );
		}

		public function testOnlyThePageInsideTheEditorLoadsTheStylesOfEveryChoice(): void {
			$answer = static function ( $method, $value ) {
				return 'is_edit_mode' === $method
					? new class( $value ) {
						private $value;
						public function __construct( $value ) { $this->value = $value; }
						public function is_edit_mode() { return $this->value; }
					}
					: new class( $value ) {
						private $value;
						public function __construct( $value ) { $this->value = $value; }
						public function is_preview_mode() { return $this->value; }
					};
			};
			$class = get_class( $this->widget );
			$optional = array( 'hssb-button-appearance', 'social-share-hssb-native-share' );
			$states = array(
				'public page'                  => array( null, array() ),
				'older Elementor'              => array( (object) array( 'editor' => new stdClass() ), array() ),
				// Elementor keeps the list from this request with the page, for its visitors.
				'request that saves the page'  => array( (object) array( 'editor' => $answer( 'is_edit_mode', true ), 'preview' => $answer( 'is_preview_mode', false ) ), array() ),
				'page inside the editor'       => array( (object) array( 'editor' => $answer( 'is_edit_mode', false ), 'preview' => $answer( 'is_preview_mode', true ) ), $optional ),
			);
			foreach ( $states as $state => list( $elementor, $expected ) ) {
				\Elementor\Plugin::$instance = $elementor;
				$this->assertSame( $expected, array_values( array_intersect( $this->widget->get_style_depends(), $optional ) ), $state );
				$stored = new $class( $this->contract['document_element'], array() );
				$this->assertSame( $expected ? $this->widget->get_style_depends() : array( 'social-share-flat', 'hssb-site-appearance' ), $stored->get_style_depends(), $state );
			}
		}

		public function testEmptyElementorNetworkSelectionRendersNothing(): void {
			$settings = $this->contract['settings'];
			$settings['icons'] = array();

			$this->assertSame( '', $this->widget->contractRender( $settings ) );
		}

	public function testStoredElementorSettingsInheritGlobalProfileLinks(): void {
			update_option(
				'zm_shbt_fld',
				array(
					'profile_links' => array(
						'facebook' => 'https://www.facebook.com/hssb',
						'youtube'  => 'https://www.youtube.com/@hssb',
						'mail'     => 'mailto:hello@example.com',
					),
				)
			);

			$output = $this->widget->contractRender( array( 'icons' => array( 'youtube', 'facebook' ) ) + $this->contract['settings'] );

			$this->assertSame( 1, preg_match_all( '/class=[\'"](facebook|youtube)[\'"]/', $output, $share ) );
			$this->assertSame( array( 'facebook' ), $share[1] );
			$this->assertMatchesRegularExpression( '/class=[\'"]facebook zmshbt-profile-link[\'"]/', $output );
			$this->assertMatchesRegularExpression( '/class=[\'"]youtube zmshbt-profile-link[\'"]/', $output );
			$this->assertMatchesRegularExpression( '/class=[\'"]mail zmshbt-profile-link[\'"]/', $output );
			$this->assertStringContainsString( 'https://www.facebook.com/hssb', $output );
		$this->assertStringContainsString( 'mailto:hello@example.com', $output );
	}

	public function testElementorCanHideInheritedProfileLinksWithTheAdditiveMode(): void {
		update_option(
			'zm_shbt_fld',
			array( 'profile_links' => array( 'facebook' => 'https://www.facebook.com/hssb' ) )
		);
		$settings = $this->contract['settings'];
		$settings['profile_links_mode'] = 'none';

		$output = $this->widget->contractRender( $settings );

		$this->assertStringNotContainsString( 'zmshbt-profile-link', $output );
	}

		public function testMalformedElementorSettingsFailClosedWithoutTypeErrors(): void {
			$output = $this->widget->contractRender(
				array(
					'title' => array( 'invalid' ),
					'iconset' => new \stdClass(),
					'iconset_type' => array( 'invalid' ),
					'icons' => array( array( 'invalid' ), 'FACEBOOK', 'x', null ),
				)
			);

			$this->assertMatchesRegularExpression( '/class=[\'"]zmshbt in_elementor bootstrap-solid square[\'"]/', $output );
			$this->assertMatchesRegularExpression( '/class=[\'"]facebook[\'"]/', $output );
			$this->assertMatchesRegularExpression( '/class=[\'"]twitter[\'"]/', $output );
		}
	}
}
