<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Network;

use InvalidArgumentException;
use LogicException;

/**
 * The networks that share a page, and those that can only be a profile link.
 *
 * has(), get(), all(), ids() and inOrder() answer for share networks only. An
 * add-on that asks has( 'instagram' ) before it registers a share network of its
 * own gets the same answer as before this plugin had an Instagram profile link.
 */
final class NetworkRegistry {
	private $networks = array();
	private $replaceable = array();

	/**
	 * A replaceable network gives way to the first later registration of its ID.
	 */
	public function register( Network $network, $replaceable = false ) {
		$id = $network->id();
		if ( isset( $this->networks[ $id ] ) && empty( $this->replaceable[ $id ] ) ) {
			throw new LogicException( 'A network with this ID is already registered.' );
		}
		if ( isset( $this->networks[ $id ] ) && $this->networks[ $id ]->isProfileOnly() ) {
			// The share network of an add-on stands behind the others, as it did before.
			unset( $this->networks[ $id ] );
		}

		$this->networks[ $id ] = $network;
		$this->replaceable[ $id ] = (bool) $replaceable;
	}

	public function has( $id ) {
		$id = (string) $id;

		return isset( $this->networks[ $id ] ) && ! $this->networks[ $id ]->isProfileOnly();
	}

	/**
	 * Whether a network with this ID would give way to one that is registered now.
	 */
	public function isReplaceable( $id ) {
		return ! empty( $this->replaceable[ (string) $id ] );
	}

	/**
	 * The IDs that add-ons took from a replaceable network. An add-on can also bring a whole
	 * registry of its own, so this compares with the networks as they were before.
	 */
	public function replacedIds( NetworkRegistry $before ) {
		$replaced = array();
		foreach ( array_intersect_key( $this->networks, array_filter( $before->replaceable ) ) as $id => $network ) {
			if ( $network !== $before->networks[ $id ] ) {
				$replaced[] = $id;
			}
		}

		return $replaced;
	}

	public function get( $id ) {
		$id = (string) $id;
		if ( ! $this->has( $id ) ) {
			throw new InvalidArgumentException( 'Unknown network ID.' );
		}

		return $this->networks[ $id ];
	}

	public function all() {
		return array_values( $this->shareable() );
	}

	/**
	 * Every network. Those with a given ID come first, in the order of the IDs.
	 */
	public function inOrder( array $ids ) {
		$networks = $this->shareable();
		$first = array_intersect_key( array_flip( $ids ), $networks );

		return array_values( array_replace( $first, $networks ) );
	}

	public function ids() {
		return array_keys( $this->shareable() );
	}

	/**
	 * Those whose button works on the page itself, such as Copy link.
	 */
	public function pageActionIds() {
		return array_keys(
			array_filter(
				$this->networks,
				static function ( Network $network ) {
					return $network->isPageAction();
				}
			)
		);
	}

	/**
	 * Every network that can be a profile link, by ID, in the order of printing. An
	 * old icon set can bring the network `twitter`. Its address is the one of X.
	 */
	public function forProfileLinks() {
		return array_filter(
			$this->networks,
			static function ( Network $network ) {
				return ! $network->isPageAction() && ! $network->isTextMessage() && 'twitter' !== $network->id();
			}
		);
	}

	public function profileOnlyIds() {
		return array_keys( array_diff_key( $this->forProfileLinks(), $this->shareable() ) );
	}

	private function shareable() {
		return array_filter(
			$this->networks,
			static function ( Network $network ) {
				return ! $network->isProfileOnly();
			}
		);
	}
}
