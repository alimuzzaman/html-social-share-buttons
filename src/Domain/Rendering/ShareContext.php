<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering;

final class ShareContext {
	private $permalink;
	private $title;
	private $description;
	private $imageUrl;

	/**
	 * @param string|\Closure $imageUrl The address of the picture, or a function that finds it.
	 */
	public function __construct( $permalink, $title, $description = '', $imageUrl = '' ) {
		$this->permalink = (string) $permalink;
		$this->title = (string) $title;
		$this->description = (string) $description;
		$this->imageUrl = $imageUrl instanceof \Closure ? $imageUrl : (string) $imageUrl;
	}

	public function permalink() {
		return $this->permalink;
	}

	public function title() {
		return $this->title;
	}

	/**
	 * Templates can use the title or the description, so both carry the text.
	 */
	public function withSharedText( $text ) {
		return new self( $this->permalink, $text, $text, $this->imageUrl );
	}

	public function description() {
		return $this->description;
	}

	public function imageUrl() {
		if ( $this->imageUrl instanceof \Closure ) {
			$this->imageUrl = (string) call_user_func( $this->imageUrl );
		}

		return $this->imageUrl;
	}

	/**
	 * Put the title, the text and the picture into a share template. Finding the picture can take
	 * a few database queries and a search of the content, so only a template that names it asks.
	 */
	public function fill( $template ) {
		$values = array(
			'%%title%%'       => $this->title,
			'%%description%%' => $this->description,
		);
		if ( false !== strpos( $template, '%%imageurl%%' ) ) {
			$values['%%imageurl%%'] = $this->imageUrl();
		}

		return str_replace( array_keys( $values ), array_map( 'rawurlencode', $values ), $template );
	}
}
