<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet;

use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\Network;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use InvalidArgumentException;

final class IconSet {
	private $id;
	private $label;
	private $stylesheet;
	private $preview;
	private $shapes;
	private $iconFiles;
	private $assetPath;
	private $profileIconFiles;

	/**
	 * @param array $iconFiles        File by the ID of a share network.
	 * @param array $profileIconFiles File by the ID of a network that can only be a profile link.
	 */
	public function __construct(
		$id,
		$label,
		$stylesheet,
		$preview,
		array $shapes,
		array $iconFiles,
		$assetPath = '',
		array $profileIconFiles = array()
	) {
		$id = (string) $id;
		$label = (string) $label;
		$stylesheet = (string) $stylesheet;
		$preview = (string) $preview;
		$assetPath = str_replace( '\\', '/', (string) $assetPath );

		if ( ! preg_match( '/^[a-z][a-z0-9-]*$/', $id ) ) {
			throw new InvalidArgumentException( 'Icon-set IDs must be lowercase slugs.' );
		}
		if ( '' === trim( $label ) ) {
			throw new InvalidArgumentException( 'Icon-set labels cannot be empty.' );
		}
		$this->assertFileName( $stylesheet );
		$this->assertFileName( $preview );
		$this->assertAssetPath( $assetPath );
		$assetPath = trim( $assetPath, '/' );

		$normalizedShapes = array();
		foreach ( $shapes as $shape ) {
			$shape = (string) $shape;
			if ( ! preg_match( '/^[a-z][a-z0-9-]*$/', $shape ) ) {
				throw new InvalidArgumentException( 'Icon-set shapes must be lowercase slugs.' );
			}
			$normalizedShapes[ $shape ] = $shape;
		}
		if ( empty( $normalizedShapes ) ) {
			throw new InvalidArgumentException( 'An icon set must support at least one shape.' );
		}

		$normalizedIcons = $this->normalizedIcons( $iconFiles );
		if ( empty( $normalizedIcons ) ) {
			throw new InvalidArgumentException( 'An icon set must define at least one icon.' );
		}

		$this->id = $id;
		$this->label = $label;
		$this->stylesheet = $stylesheet;
		$this->preview = $preview;
		$this->shapes = array_values( $normalizedShapes );
		$this->iconFiles = $normalizedIcons;
		$this->assetPath = $assetPath;
		$this->profileIconFiles = $this->normalizedIcons( $profileIconFiles );
	}

	public function id() {
		return $this->id;
	}

	public function label() {
		return $this->label;
	}

	public function stylesheet() {
		return $this->stylesheet;
	}

	public function preview() {
		return $this->preview;
	}

	public function shapes() {
		return $this->shapes;
	}

	public function iconFiles() {
		return $this->iconFiles;
	}

	/**
	 * Those of the networks without a share button that have an icon in this set.
	 */
	public function profileIconIds( NetworkRegistry $networks ) {
		return array_intersect( array_keys( $this->profileIconFiles ), $networks->profileOnlyIds() );
	}

	/**
	 * Return the plugin-relative directory that contains this icon set.
	 *
	 * An empty value retains the original resolver behaviour, where an icon
	 * set lives below the resolver's configured root using its identifier.
	 */
	public function assetPath() {
		return $this->assetPath;
	}

	public function hasIcon( $networkId ) {
		return isset( $this->iconFiles[ (string) $networkId ] );
	}

	/**
	 * A share network that an add-on registered under the ID of a profile network
	 * has only the icons of the add-on, as before this plugin had one of its own.
	 */
	public function hasProfileIcon( Network $network ) {
		return $this->hasIcon( $network->id() ) ||
			( $network->isProfileOnly() && isset( $this->profileIconFiles[ $network->id() ] ) );
	}

	public function iconFile( $networkId ) {
		$networkId = (string) $networkId;
		$iconFiles = $this->iconFiles + $this->profileIconFiles;
		if ( ! isset( $iconFiles[ $networkId ] ) ) {
			throw new InvalidArgumentException( 'The icon set does not contain this network.' );
		}

		return $iconFiles[ $networkId ];
	}

	private function normalizedIcons( array $iconFiles ) {
		$normalized = array();
		foreach ( $iconFiles as $networkId => $fileName ) {
			$networkId = (string) $networkId;
			if ( ! preg_match( '/^[a-z][a-z0-9-]*$/', $networkId ) ) {
				throw new InvalidArgumentException( 'Icon network IDs must be lowercase slugs.' );
			}
			$this->assertFileName( (string) $fileName );
			$normalized[ $networkId ] = (string) $fileName;
		}

		return $normalized;
	}

	private function assertFileName( $fileName ) {
		if (
			'' === $fileName ||
			basename( $fileName ) !== $fileName ||
			! preg_match( '/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $fileName )
		) {
			throw new InvalidArgumentException( 'Icon-set asset values must be plain file names.' );
		}
	}

	private function assertAssetPath( $assetPath ) {
		if ( '' === $assetPath ) {
			return;
		}

		if (
			0 === strpos( $assetPath, '/' ) ||
			false !== strpos( $assetPath, '..' ) ||
			! preg_match( '#^[A-Za-z0-9][A-Za-z0-9._/-]*$#', $assetPath )
		) {
			throw new InvalidArgumentException( 'Icon-set asset paths must be safe relative paths.' );
		}
	}
}
