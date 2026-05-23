<?php
/**
 * Channel Manager — symmetric encryption helper.
 *
 * Encrypts/decrypts channel API keys before they are persisted. Uses the WP
 * `AUTH_KEY` / `SECURE_AUTH_KEY` salts as the master secret so backups of
 * `wp_options` and `*_channel_settings` are useless without the host's
 * `wp-config.php`. AEAD via libsodium when available, AES-256-CBC + HMAC as
 * fall-back so it works on shared hosts where libsodium isn't compiled in.
 *
 * Format on disk: `v1.<base64(payload)>` so future schemes can be introduced
 * without a destructive migration.
 *
 * @package BoatBookingCore\ChannelManager
 */

namespace BoatBookingCore\ChannelManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Encryption {

	/**
	 * Encrypt a plaintext secret. Returns an empty string on empty input so
	 * callers can pass user input through unconditionally.
	 *
	 * @param string $plaintext
	 * @return string Ciphertext (versioned, base64-armoured) or '' on empty input.
	 */
	public static function encrypt( $plaintext ) {
		if ( $plaintext === '' || $plaintext === null ) {
			return '';
		}

		$key = self::master_key();
		if ( $key === '' ) {
			// No usable key — refuse silently rather than store plaintext.
			return '';
		}

		if ( self::has_sodium() ) {
			$nonce      = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$ciphertext = sodium_crypto_secretbox( $plaintext, $nonce, $key );
			return 'v1.' . base64_encode( $nonce . $ciphertext );
		}

		// OpenSSL fall-back: AES-256-CBC + HMAC-SHA256 (encrypt-then-MAC).
		$iv         = random_bytes( 16 );
		$enc_key    = substr( $key, 0, 32 );
		$mac_key    = substr( hash( 'sha256', $key . '|mac', true ), 0, 32 );
		$ciphertext = openssl_encrypt( $plaintext, 'aes-256-cbc', $enc_key, OPENSSL_RAW_DATA, $iv );
		if ( $ciphertext === false ) {
			return '';
		}
		$mac = hash_hmac( 'sha256', $iv . $ciphertext, $mac_key, true );
		return 'v0.' . base64_encode( $iv . $mac . $ciphertext );
	}

	/**
	 * Decrypt a value produced by {@see self::encrypt()}.
	 *
	 * @return string Plaintext, or '' if the value is empty/corrupted/forged.
	 */
	public static function decrypt( $ciphertext ) {
		if ( ! is_string( $ciphertext ) || $ciphertext === '' ) {
			return '';
		}
		$key = self::master_key();
		if ( $key === '' ) {
			return '';
		}

		if ( strpos( $ciphertext, 'v1.' ) === 0 && self::has_sodium() ) {
			$raw = base64_decode( substr( $ciphertext, 3 ), true );
			if ( $raw === false || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
				return '';
			}
			$nonce = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$enc   = substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$plain = @sodium_crypto_secretbox_open( $enc, $nonce, $key );
			return $plain === false ? '' : $plain;
		}

		if ( strpos( $ciphertext, 'v0.' ) === 0 ) {
			$raw = base64_decode( substr( $ciphertext, 3 ), true );
			if ( $raw === false || strlen( $raw ) <= 48 ) {
				return '';
			}
			$iv      = substr( $raw, 0, 16 );
			$mac     = substr( $raw, 16, 32 );
			$enc     = substr( $raw, 48 );
			$enc_key = substr( $key, 0, 32 );
			$mac_key = substr( hash( 'sha256', $key . '|mac', true ), 0, 32 );
			$check   = hash_hmac( 'sha256', $iv . $enc, $mac_key, true );
			if ( ! hash_equals( $mac, $check ) ) {
				return '';
			}
			$plain = openssl_decrypt( $enc, 'aes-256-cbc', $enc_key, OPENSSL_RAW_DATA, $iv );
			return $plain === false ? '' : $plain;
		}

		return '';
	}

	/**
	 * Mask a stored API key for safe display in the admin (last 4 chars only).
	 */
	public static function mask( $ciphertext ) {
		$plain = self::decrypt( $ciphertext );
		if ( $plain === '' ) {
			return '';
		}
		$len = strlen( $plain );
		if ( $len <= 4 ) {
			return str_repeat( '•', $len );
		}
		return str_repeat( '•', max( 4, $len - 4 ) ) . substr( $plain, -4 );
	}

	/** Derive a 32-byte key from the site's WP salts. */
	private static function master_key() {
		$material = '';
		if ( defined( 'AUTH_KEY' ) )        { $material .= AUTH_KEY; }
		if ( defined( 'SECURE_AUTH_KEY' ) ) { $material .= SECURE_AUTH_KEY; }
		if ( defined( 'LOGGED_IN_KEY' ) )   { $material .= LOGGED_IN_KEY; }
		if ( defined( 'NONCE_KEY' ) )       { $material .= NONCE_KEY; }

		if ( $material === '' ) {
			// Last-resort key tied to the install; weaker but better than nothing.
			$material = (string) get_option( 'siteurl', '' ) . (string) get_option( 'admin_email', '' );
		}

		return hash( 'sha256', 'bbc-cm-keyderiv|' . $material, true );
	}

	private static function has_sodium() {
		return function_exists( 'sodium_crypto_secretbox' )
			&& defined( 'SODIUM_CRYPTO_SECRETBOX_NONCEBYTES' );
	}
}
