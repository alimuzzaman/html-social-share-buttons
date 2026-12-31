<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Network;

use InvalidArgumentException;
use LogicException;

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

		$this->networks[ $id ] = $network;
		$this->replaceable[ $id ] = (bool) $replaceable;
	}

	public function has( $id ) {
		return isset( $this->networks[ (string) $id ] );
	}

	public function get( $id ) {
		$id = (string) $id;
		if ( ! isset( $this->networks[ $id ] ) ) {
			throw new InvalidArgumentException( 'Unknown network ID.' );
		}

		return $this->networks[ $id ];
	}

	public function all() {
		return array_values( $this->networks );
	}

	/**
	 * Every network. Those with a given ID come first, in the order of the IDs.
	 */
	public function inOrder( array $ids ) {
		$first = array_intersect_key( array_flip( $ids ), $this->networks );

		return array_values( array_replace( $first, $this->networks ) );
	}

	public function ids() {
		return array_keys( $this->networks );
	}
}
