<?php
/**
 * Owner value object.
 *
 * @package Pinnit
 */

namespace Pinnit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Identifies the owner of a list. Constructed only from server-derived
 * values (see Identity); request input never reaches this object directly.
 */
final class Owner {

	public const TYPE_USER  = 'user';
	public const TYPE_GUEST = 'guest';

	/**
	 * Owner type: self::TYPE_USER or self::TYPE_GUEST.
	 *
	 * @var string
	 */
	private $type;

	/**
	 * Owner reference: user ID string or SHA-256 hex of the guest token.
	 *
	 * @var string
	 */
	private $ref;

	/**
	 * WordPress user ID for user owners, 0 otherwise.
	 *
	 * @var int
	 */
	private $user_id;

	/**
	 * True when resolved from a share ID; such owners are read-only.
	 *
	 * @var bool
	 */
	private $read_only;

	/**
	 * Build an owner from server-derived values only.
	 *
	 * @param string $type      Owner type.
	 * @param string $ref       Owner reference.
	 * @param int    $user_id   User ID when known.
	 * @param bool   $read_only True for share-resolved owners.
	 */
	private function __construct( string $type, string $ref, int $user_id = 0, bool $read_only = false ) {
		$this->type      = $type;
		$this->ref       = $ref;
		$this->user_id   = $user_id;
		$this->read_only = $read_only;
	}

	/**
	 * Owner for an authenticated WordPress user.
	 *
	 * @param int $user_id Verified user ID.
	 * @return self
	 */
	public static function from_user( int $user_id ): self {
		return new self( self::TYPE_USER, (string) $user_id, $user_id );
	}

	/**
	 * Owner for a validated guest token (pass the stored hash, not the token).
	 *
	 * @param string $token_hash SHA-256 hex of the guest token.
	 * @return self
	 */
	public static function from_guest_hash( string $token_hash ): self {
		return new self( self::TYPE_GUEST, $token_hash );
	}

	/**
	 * Read-only owner resolved from a share ID.
	 *
	 * @param string $type  Owner type.
	 * @param string $ref   Owner reference.
	 * @param int    $user_id User ID when known.
	 * @return self
	 */
	public static function from_share( string $type, string $ref, int $user_id = 0 ): self {
		return new self( $type, $ref, $user_id, true );
	}

	/**
	 * Owner type.
	 *
	 * @return string
	 */
	public function type(): string {
		return $this->type;
	}

	/**
	 * Owner reference (user ID string or guest token hash).
	 *
	 * @return string
	 */
	public function ref(): string {
		return $this->ref;
	}

	/**
	 * WordPress user ID, 0 for guests.
	 *
	 * @return int
	 */
	public function user_id(): int {
		return $this->user_id;
	}

	/**
	 * Whether this is a user owner.
	 *
	 * @return bool
	 */
	public function is_user(): bool {
		return self::TYPE_USER === $this->type;
	}

	/**
	 * Read-only owners (share-resolved) may never mutate a list.
	 *
	 * @return bool
	 */
	public function is_read_only(): bool {
		return $this->read_only;
	}

	/**
	 * Persistable columns.
	 *
	 * @return array{owner_type: string, owner_ref: string}
	 */
	public function columns(): array {
		return array(
			'owner_type' => $this->type,
			'owner_ref'  => $this->ref,
		);
	}
}
