<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Network;

use InvalidArgumentException;

final class Network {
	const KIND_SHARE = 'share';
	/** Copies the resolved page URL instead of opening a share service. */
	const KIND_COPY = 'copy';
	const KIND_NATIVE = 'native';
	/** Opens the print dialog of the browser. */
	const KIND_PRINT = 'print';
	/** Opens the app for text messages, with the title and the address of the page in it. */
	const KIND_MESSAGE = 'message';
	/** Has no address for sharing a page, so it can only stand among the profile links. */
	const KIND_PROFILE = 'profile';

	/** These work on the page itself. They open no share service, so they have no template. */
	const PAGE_ACTIONS = array( self::KIND_COPY, self::KIND_NATIVE, self::KIND_PRINT );
	const KINDS = array(
		self::KIND_SHARE,
		self::KIND_COPY,
		self::KIND_NATIVE,
		self::KIND_PRINT,
		self::KIND_MESSAGE,
		self::KIND_PROFILE,
	);

	private $id;
	private $label;
	private $cssClass;
	private $defaultShareTemplate;
	private $placeholders;
	private $enabledByDefault;
	private $kind;

	public function __construct(
		$id,
		$label,
		$cssClass,
		$defaultShareTemplate,
		array $placeholders,
		$enabledByDefault,
		$kind = self::KIND_SHARE
	) {
		$id = (string) $id;
		$label = (string) $label;
		$cssClass = (string) $cssClass;
		$defaultShareTemplate = (string) $defaultShareTemplate;

		if ( ! preg_match( '/^[a-z][a-z0-9-]*$/', $id ) ) {
			throw new InvalidArgumentException( 'Network IDs must be lowercase slugs.' );
		}
		if ( '' === trim( $label ) ) {
			throw new InvalidArgumentException( 'Network labels cannot be empty.' );
		}
		if ( ! preg_match( '/^[a-z][a-z0-9_-]*$/', $cssClass ) ) {
			throw new InvalidArgumentException( 'Network CSS classes must be safe identifiers.' );
		}
		if ( ! in_array( $kind, self::KINDS, true ) ) {
			throw new InvalidArgumentException( 'Unknown network kind.' );
		}
		$normalizedPlaceholders = array();
		foreach ( $placeholders as $placeholder ) {
			$placeholder = (string) $placeholder;
			if ( ! preg_match( '/^%%[a-z]+%%$/', $placeholder ) ) {
				throw new InvalidArgumentException( 'Network placeholders must use the %%name%% form.' );
			}
			$normalizedPlaceholders[ $placeholder ] = $placeholder;
		}

		preg_match_all( '/%%[a-z]+%%/', $defaultShareTemplate, $templatePlaceholders );
		foreach ( array_unique( $templatePlaceholders[0] ) as $placeholder ) {
			if ( ! isset( $normalizedPlaceholders[ $placeholder ] ) ) {
				throw new InvalidArgumentException( 'The share template contains an undeclared placeholder.' );
			}
		}

		$this->id = $id;
		$this->label = $label;
		$this->cssClass = $cssClass;
		$this->defaultShareTemplate = $defaultShareTemplate;
		$this->placeholders = array_values( $normalizedPlaceholders );
		$this->enabledByDefault = (bool) $enabledByDefault;
		$this->kind = $kind;
	}

	public function id() {
		return $this->id;
	}

	public function label() {
		return $this->label;
	}

	public function cssClass() {
		return $this->cssClass;
	}

	public function defaultShareTemplate() {
		return $this->defaultShareTemplate;
	}

	public function placeholders() {
		return $this->placeholders;
	}

	public function enabledByDefault() {
		return $this->enabledByDefault;
	}

	public function kind() {
		return $this->kind;
	}

	public function isCopyAction() {
		return self::KIND_COPY === $this->kind;
	}

	public function isNativeAction() {
		return self::KIND_NATIVE === $this->kind;
	}

	public function isPrintAction() {
		return self::KIND_PRINT === $this->kind;
	}

	public function isPageAction() {
		return in_array( $this->kind, self::PAGE_ACTIONS, true );
	}

	public function isTextMessage() {
		return self::KIND_MESSAGE === $this->kind;
	}

	/**
	 * Whether its link opens an app of the device. Such a link needs no new tab and no small window.
	 */
	public function opensApp() {
		return 'mail' === $this->id || $this->isTextMessage();
	}

	public function isProfileOnly() {
		return self::KIND_PROFILE === $this->kind;
	}
}
