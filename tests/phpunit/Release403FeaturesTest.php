<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Placement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsDefaults;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsCodec;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Widget\ShareWidget;

final class Release403FeaturesTest extends WP_UnitTestCase {
	const PLACE = array( 'title' => 'Fish & chips', 'iconset' => 'flat', 'iconset_type' => 'square' );
	const EDITORS = array( 'zm-sh-social-share-block', 'zm-sh-social-links-block', 'hssb-share-quote-block' );

	protected function setUp(): void {
		parent::setUp();
		$this->clearEditorData();
	}

	protected function tearDown(): void {
		$this->clearEditorData();
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	private function clearEditorData() {
		foreach ( self::EDITORS as $handle ) {
			wp_scripts()->add_data( $handle, 'data', '' );
		}
	}

	private function block( $name, array $attributes ) {
		return do_blocks( '<!-- wp:html-social-share/' . $name . ' ' . wp_json_encode( $attributes ) . ' /-->' );
	}

	/**
	 * Every place that prints a title of the plugin.
	 */
	private function titledPlaces( array $settings ) {
		update_option( 'zm_shbt_fld', $settings + self::PLACE + array( 'icons' => array( 'x' => '1' ) ) );
		$frontend = LegacyApi::plugin()->frontend();
		$links = array( 'profile_links_mode' => 'custom', 'profile_links' => array( 'x' => 'https://x.com/example' ) );

		return array(
			'above the content' => $frontend->renderPlacement( Placement::BEFORE_CONTENT, 'in_widget' ),
			'below the content' => $frontend->renderPlacement( Placement::AFTER_CONTENT, 'in_widget' ),
			'shortcode'         => do_shortcode( '[zm_sh_btn title="Fish & chips" icons="x" iconset="flat"]' ),
			'links shortcode'   => do_shortcode( '[hssb_profile_links title="Fish & chips" x="https://x.com/example" iconset="flat"]' ),
			'WPBakery'          => LegacyApi::plugin()->wpBakery()->render( self::PLACE + array( 'icons' => 'x' ) ),
			'links block'       => $this->block( 'social-links', self::PLACE + $links ),
			'share block'       => $this->block( 'social-share', self::PLACE + array( 'show_title' => true, 'icons' => array( 'x' ) ) ),
			'PHP'               => zm_sh_btn( self::PLACE + array( 'show_title' => true, 'class' => 'in_php_function', 'icons' => array( 'x' ) ) ),
		);
	}

	/**
	 * The name of each link in a row, by its network. A name that belongs to a link
	 * that opens in a new tab stands in the first list.
	 */
	private function names( $html ) {
		$document = new DOMDocument();
		$document->loadHTML( '<?xml encoding="utf-8"?>' . $html, LIBXML_NOERROR | LIBXML_NOWARNING );
		$names = array( 'new tab' => array(), 'same tab' => array() );
		foreach ( $document->getElementsByTagName( 'a' ) as $link ) {
			$where = '_blank' === $link->getAttribute( 'target' ) ? 'new tab' : 'same tab';
			$names[ $where ][] = $link->getAttribute( 'aria-label' );
		}

		return $names;
	}

	public function testEveryTitleIsTheChosenElement(): void {
		foreach ( array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p' ) as $tag ) {
			foreach ( $this->titledPlaces( array( 'heading_tag' => $tag ) ) as $place => $html ) {
				$this->assertMatchesRegularExpression( "/^(<div class=\"wp-block-[\w-]+\">)?<{$tag} class='hssb-heading'>Fish &amp; chips<\/{$tag}><div class='zmshbt /", $html, "{$tag}, {$place}" );
			}
		}
		foreach ( $this->titledPlaces( array( 'heading_tag' => 'p', 'button_alignment' => 'center' ) ) as $place => $html ) {
			$this->assertStringContainsString( "<p class='hssb-heading hssb-align--center'>Fish &amp; chips</p><div class='zmshbt ", $html, $place );
		}
	}

	/**
	 * CSS cannot measure the bar on a phone, so it counts the buttons: six on a line, or five large ones. A new
	 * network can need one line more.
	 */
	public function testThePhoneBarHasRoomForEveryButton(): void {
		$networks = LegacyApi::plugin()->networks();
		$most = count( $networks->all() ) + 1 + count( $networks->forProfileLinks() );
		$css = file_get_contents( dirname( __DIR__, 2 ) . '/assets/frontend/button-appearance.css' );
		preg_match_all( '/> :nth-child\((\d+)\)\),\s+html:has\([^{]+--large[^{]+> :nth-child\((\d+)\)\) \{\s+--hssb-bar-lines: (\d+);/', $css, $steps, PREG_SET_ORDER );

		$this->assertGreaterThan( 30, $most );
		foreach ( $steps as $index => list( , $first, $firstLarge, $lines ) ) {
			$this->assertSame( array( $index + 2, 6 * $index + 7, 5 * $index + 6 ), array( (int) $lines, (int) $first, (int) $firstLarge ) );
		}
		$this->assertGreaterThanOrEqual( $most, 5 * $lines );
	}

	public function testTheThemeDecidesAboutTheTitleOfAClassicWidget(): void {
		update_option( 'zm_shbt_fld', array( 'heading_tag' => 'h2' ) );
		$plugin = LegacyApi::plugin();
		$widget = new ShareWidget( $plugin->renderer(), $plugin->settings(), $plugin->iconSets(), $plugin->networks(), $plugin->frontend()->assets(), $plugin->config() );
		ob_start();
		$widget->widget( array( 'before_title' => '<h6>', 'after_title' => '</h6>' ), array( 'title' => 'Fish', 'icons' => array( 'x' => '1' ) ) + self::PLACE );
		$html = (string) ob_get_clean();

		$this->assertStringStartsWith( '<h6>Fish</h6><div class=', $html );
		$this->assertStringNotContainsString( 'hssb-heading', $html );
	}

	public function testOnlyTheOfferedElementsCanBeStoredAndPrinted(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$plugin = LegacyApi::plugin();
		foreach ( array( 'h1', 'H2', ' h2', 'div', 'script', 'h2 onclick=alert(1)', '', '0', 0, true, null, array( 'h2' ), 'h3' ) as $word ) {
			$name = wp_json_encode( $word );
			$html = $this->titledPlaces( array( 'heading_tag' => $word ) )['shortcode'];
			$this->assertStringStartsWith( "<h3 class='hssb-heading'>Fish &amp; chips</h3>", $html, $name );
			$this->assertArrayNotHasKey( 'heading_tag', $plugin->admin()->sanitize( array( 'title' => 'Share', 'heading_tag' => $word ) ), $name );
		}
		foreach ( array( 'h2', 'h4', 'h5', 'h6', 'p' ) as $word ) {
			$this->assertSame( $word, $plugin->admin()->sanitize( array( 'title' => 'Share', 'heading_tag' => $word ) )['heading_tag'] );
		}
	}

	public function testTheOptionHoldsOnlyWhatDiffers(): void {
		$codec = new OptionSettingsCodec();
		$chosen = array( 'heading_tag' => 'p', 'announce_new_tab' => true );
		$this->assertSame( $chosen, array_intersect_key( $codec->encode( $codec->decode( $chosen ), array() ), $chosen ) );
		$this->assertSame( array(), array_intersect_key( $codec->encode( SettingsDefaults::create(), $chosen ), $chosen ) );
		// A tool that writes the option may store the word.
		$this->assertFalse( $codec->decode( array( 'announce_new_tab' => 'false' ) )->announceNewTab() );
	}

	/**
	 * Blocks that were saved before have a title that their page never showed.
	 */
	public function testTheShareBlockShowsItsTitleOnlyWhenThatIsChosen(): void {
		$block = array( 'icons' => array( 'x' ), 'iconset' => 'flat' );
		$plain = $this->block( 'social-share', $block );
		$row = "<div class='zmshbt in_block flat square'>";
		$this->assertSame( 1, substr_count( $plain, $row ) );
		foreach ( array( array( 'title' => 'Share this' ), array( 'title' => 'Share this', 'show_title' => false ), array( 'title' => '', 'show_title' => true ), array( 'title' => ' ', 'show_title' => true ) ) as $attributes ) {
			$this->assertSame( $plain, $this->block( 'social-share', $block + $attributes ), wp_json_encode( $attributes ) );
		}
		// The editor does not store a title that nobody changed.
		$this->assertSame( str_replace( $row, "<h3 class='hssb-heading'>Share this page</h3>" . $row, $plain ), $this->block( 'social-share', $block + array( 'show_title' => true ) ) );
		$this->assertStringStartsWith(
			"<h3 class='hssb-heading hssb-align--right'>&lt;b&gt;</h3><div class='zmshbt in_block flat square hssb-align--right'>",
			zm_sh_btn( array( 'class' => 'in_block', 'iconset' => 'flat', 'title' => '<b>', 'show_title' => true, 'alignment' => 'right', 'icons' => array( 'x' ) ) )
		);
	}

	public function testANetworkRowWithoutButtonsHasNoTitle(): void {
		foreach ( array( 'h3', 'p' ) as $tag ) {
			update_option( 'zm_shbt_fld', array( 'heading_tag' => $tag ) );
			$this->assertStringNotContainsString( 'hssb-heading', $this->block( 'social-links', array( 'title' => 'Follow us', 'profile_links_mode' => 'none' ) ) );
			$this->assertStringNotContainsString( 'hssb-heading', zm_sh_btn( array( 'class' => 'left', 'title' => 'Share', 'icons' => array( 'x' ) ) ) );
		}
	}

	public function testTheEditorKnowsTheElementOfTheTitle(): void {
		foreach ( array( 'p', 'h3' ) as $tag ) {
			$this->clearEditorData();
			update_option( 'zm_shbt_fld', array( 'heading_tag' => $tag ) );
			LegacyApi::plugin()->block()->localizeEditorScripts();
			foreach ( self::EDITORS as $handle ) {
				$this->assertStringContainsString( '"headingTag":"' . $tag . '"', wp_scripts()->get_data( $handle, 'data' ), $handle );
			}
		}
	}

	public function testTheNameOfALinkCanSayThatItLeavesThePage(): void {
		$share = array( 'Share on Facebook', 'Share on X', 'Share on Mastodon' );
		$profiles = array( 'Visit our X profile', 'Subscribe to our RSS feed' );
		$others = array( 'Share by email', 'Copy link', 'Contact us by email' );
		$settings = array( 'profile_links' => array( 'x' => 'https://x.com/example', 'rss' => 'https://example.org/feed/', 'mail' => 'mailto:me@example.org' ) );
		$add = static function ( array $names, $words ) {
			return array_map( static function ( $name ) use ( $words ) { return $name . $words; }, $names );
		};
		$inTab = ' (opens in a new tab)';
		$inWindow = ' (opens in a new window)';
		$cases = array(
			'untouched'   => array( array(), array_merge( $share, $profiles ) ),
			'window only' => array( array( 'open_in_popup' => true ), array_merge( $share, $profiles ) ),
			'tab'         => array( array( 'announce_new_tab' => true ), $add( array_merge( $share, $profiles ), $inTab ) ),
			// Only a share link opens in the small window.
			'window'      => array( array( 'announce_new_tab' => true, 'open_in_popup' => true ), array_merge( $add( $share, $inWindow ), $add( $profiles, $inTab ) ) ),
		);
		$icons = array( 'facebook', 'x', 'mastodon', 'mail', 'copy', 'native' );
		foreach ( $cases as $name => list( $choices, $newTab ) ) {
			update_option( 'zm_shbt_fld', $settings + $choices );
			foreach ( array( 'square' => 'bootstrap-solid', 'circle' => 'tabler-outline' ) as $shape => $iconSet ) {
				foreach ( array( 'left', 'in_shortcode' ) as $class ) {
					$names = $this->names( zm_sh_btn( array( 'class' => $class, 'iconset' => $iconSet, 'iconset_type' => $shape, 'icons' => $icons ) ) );
					$this->assertEqualsCanonicalizing( $newTab, $names['new tab'], $name );
					$this->assertEqualsCanonicalizing( $others, $names['same tab'], $name );
				}
			}
		}
	}

	/**
	 * Only the spoken name gets the words. The name that stands on the button stays short.
	 */
	public function testTheNameOnTheButtonStaysAsItIs(): void {
		update_option( 'zm_shbt_fld', array( 'announce_new_tab' => true, 'show_labels' => true ) );
		$html = zm_sh_btn( array( 'class' => 'in_shortcode', 'iconset' => 'flat', 'icons' => array( 'x', 'mail' ) ) );
		$this->assertStringContainsString( "aria-label='Share on X (opens in a new tab)'><span class='hssb-label'>X</span></a>", $html );
		$this->assertStringContainsString( "aria-label='Share by email'><span class='hssb-label'>Email</span></a>", $html );
	}

	public function testOnlyAYesTurnsTheAnnouncementOn(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$plugin = LegacyApi::plugin();
		foreach ( array( '1' => true, 'on' => true, 'true' => true, '0' => false, 'false' => false, '' => false ) as $word => $isOn ) {
			update_option( 'zm_shbt_fld', $plugin->admin()->sanitize( array( 'title' => 'Share', 'announce_new_tab' => (string) $word ) ) );
			$this->assertSame( $isOn, $plugin->settings()->load()->announceNewTab(), "'{$word}'" );
		}
		// A browser sends nothing for an empty checkbox.
		update_option( 'zm_shbt_fld', $plugin->admin()->sanitize( array( 'title' => 'Share' ) ) );
		$this->assertFalse( $plugin->settings()->load()->announceNewTab() );
		$this->assertArrayNotHasKey( 'announce_new_tab', get_option( 'zm_shbt_fld' ) );
	}
}
