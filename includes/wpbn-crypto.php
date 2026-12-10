<?php
/**
 * Backup encryption core (format v2: PBKDF2 + AES-256-CBC + HMAC-SHA256).
 *
 * @package NotaBackupRestore
 */

defined( 'ABSPATH' ) || exit;

// ── WPBN CRYPTO CORE — BEGIN ────────────────────────────────────────────────
// Standalone code: an identical copy lives in includes/installer-template.tpl
// (and, in Premium, includes/recovery-template.php) because those scripts run
// without WordPress. Change every copy together.
//
// Format v2 (one self-contained blob per encrypted file):
//   "WPBNENC2" | iterations (uint32 BE) | salt (16) | key check (8) | IV (16)
//   | AES-256-CBC ciphertext (PKCS#7) | HMAC-SHA256 tag (32)
// PBKDF2-HMAC-SHA256(password, salt, iterations) → 64 bytes: AES key | HMAC key.
// The tag covers everything before it (encrypt-then-MAC). The key check tells
// a wrong password apart from a damaged file.
// Format v1 (older backups): IV (16) | ciphertext, key = SHA-256(password).
if ( ! function_exists( 'wpbn_crypto_derive' ) ) {

	function wpbn_crypto_available() {
		return extension_loaded( 'openssl' ) && function_exists( 'hash_pbkdf2' ) && function_exists( 'random_bytes' );
	}

	function wpbn_crypto_derive( $password, $salt, $iterations ) {
		static $cache = array();
		$ck = hash( 'sha256', $password . "\0" . $salt . pack( 'N', $iterations ), true );
		if ( ! isset( $cache[ $ck ] ) ) {
			$km           = hash_pbkdf2( 'sha256', (string) $password, $salt, (int) $iterations, 64, true );
			$mac_key      = substr( $km, 32, 32 );
			$cache[ $ck ] = array(
				'enc' => substr( $km, 0, 32 ),
				'mac' => $mac_key,
				'kcv' => substr( hash_hmac( 'sha256', 'wpbn-key-check', $mac_key, true ), 0, 8 ),
			);
		}
		return $cache[ $ck ];
	}

	/** Builds a fresh v2 header; returns array( header, keys ). */
	function wpbn_crypto_new_header( $password ) {
		$iterations = 600000;
		$salt       = random_bytes( 16 );
		$iv         = random_bytes( 16 );
		$k          = wpbn_crypto_derive( $password, $salt, $iterations );
		return array( 'WPBNENC2' . pack( 'N', $iterations ) . $salt . $k['kcv'] . $iv, $k, $iv );
	}

	function wpbn_crypto_parse_header( $head, &$err ) {
		if ( strlen( $head ) !== 52 || substr( $head, 0, 8 ) !== 'WPBNENC2' ) { $err = 'corrupt'; return false; }
		$n          = unpack( 'N', substr( $head, 8, 4 ) );
		$iterations = (int) $n[1];
		if ( $iterations < 1000 || $iterations > 10000000 ) { $err = 'corrupt'; return false; }
		return array(
			'iterations' => $iterations,
			'salt'       => substr( $head, 12, 16 ),
			'kcv'        => substr( $head, 28, 8 ),
			'iv'         => substr( $head, 36, 16 ),
		);
	}

	function wpbn_crypto_is_v2( $data ) {
		return is_string( $data ) && substr( $data, 0, 8 ) === 'WPBNENC2';
	}

	/** Reads exactly $n bytes unless the stream ends first (zip:// streams return short reads). */
	function wpbn_crypto_read( $fh, $n ) {
		$buf = '';
		while ( $n > 0 && ! feof( $fh ) ) {
			$part = fread( $fh, min( $n, 1048576 ) );
			if ( $part === false || $part === '' ) break;
			$buf .= $part;
			$n   -= strlen( $part );
		}
		return $buf;
	}

	function wpbn_crypto_write( $fh, $data ) {
		$len = strlen( $data );
		for ( $done = 0; $done < $len; $done += $w ) {
			$w = fwrite( $fh, $done === 0 ? $data : substr( $data, $done ) );
			if ( ! $w ) return false;
		}
		return true;
	}

	function wpbn_crypto_encrypt_string( $plain, $password ) {
		list( $head, $k, $iv ) = wpbn_crypto_new_header( $password );
		$ct = openssl_encrypt( (string) $plain, 'AES-256-CBC', $k['enc'], OPENSSL_RAW_DATA, $iv );
		if ( $ct === false ) return false;
		$body = $head . $ct;
		return $body . hash_hmac( 'sha256', $body, $k['mac'], true );
	}

	/** Decrypts a v2 or v1 blob. On failure returns false and sets $err (see wpbn_crypto_error_message()). */
	function wpbn_crypto_decrypt_string( $blob, $password, &$err = null ) {
		$err = '';
		if ( ! is_string( $blob ) || strlen( $blob ) < 32 ) { $err = 'corrupt'; return false; }
		if ( ! wpbn_crypto_is_v2( $blob ) ) {
			$plain = openssl_decrypt( substr( $blob, 16 ), 'AES-256-CBC', hash( 'sha256', (string) $password, true ), OPENSSL_RAW_DATA, substr( $blob, 0, 16 ) );
			if ( $plain === false ) $err = 'legacy';
			return $plain;
		}
		$h = wpbn_crypto_parse_header( substr( $blob, 0, 52 ), $err );
		if ( ! $h ) return false;
		$ct_len = strlen( $blob ) - 52 - 32;
		if ( $ct_len < 16 || $ct_len % 16 ) { $err = 'corrupt'; return false; }
		$k = wpbn_crypto_derive( $password, $h['salt'], $h['iterations'] );
		if ( ! hash_equals( $k['kcv'], $h['kcv'] ) ) { $err = 'password'; return false; }
		if ( ! hash_equals( hash_hmac( 'sha256', substr( $blob, 0, -32 ), $k['mac'], true ), substr( $blob, -32 ) ) ) { $err = 'corrupt'; return false; }
		$plain = openssl_decrypt( substr( $blob, 52, $ct_len ), 'AES-256-CBC', $k['enc'], OPENSSL_RAW_DATA, $h['iv'] );
		if ( $plain === false ) $err = 'corrupt';
		return $plain;
	}

	/** Streams $in_len bytes from $in to $out as a v2 blob, 1 MB at a time. */
	function wpbn_crypto_encrypt_stream( $in, $in_len, $out, $password ) {
		list( $head, $k, $iv ) = wpbn_crypto_new_header( $password );
		$mac = hash_init( 'sha256', HASH_HMAC, $k['mac'] );
		hash_update( $mac, $head );
		if ( ! wpbn_crypto_write( $out, $head ) ) return false;
		$remaining = max( 0, (int) $in_len );
		do {
			$n    = min( 1048576, $remaining );
			$data = $n > 0 ? wpbn_crypto_read( $in, $n ) : '';
			if ( strlen( $data ) !== $n ) return false;
			$remaining -= $n;
			$last       = ( $remaining === 0 );
			$ct         = openssl_encrypt( $data, 'AES-256-CBC', $k['enc'], $last ? OPENSSL_RAW_DATA : ( OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING ), $iv );
			if ( $ct === false || $ct === '' ) return false;
			$iv = substr( $ct, -16 );
			hash_update( $mac, $ct );
			if ( ! wpbn_crypto_write( $out, $ct ) ) return false;
		} while ( ! $last );
		return wpbn_crypto_write( $out, hash_final( $mac, true ) );
	}

	/**
	 * Streams a v2 or v1 blob of $in_len bytes from $in, writing plaintext to $out.
	 * Plaintext is written before the v2 tag is checked: on false the caller MUST
	 * discard everything written to $out. Sets $err on failure.
	 */
	function wpbn_crypto_decrypt_stream( $in, $in_len, $out, $password, &$err = null ) {
		$err    = '';
		$in_len = (int) $in_len;
		$first  = wpbn_crypto_read( $in, 16 );
		if ( $in_len < 32 || strlen( $first ) !== 16 ) { $err = 'corrupt'; return false; }
		$mac = null;
		if ( ! wpbn_crypto_is_v2( $first ) ) {
			$key       = hash( 'sha256', (string) $password, true );
			$iv        = $first;
			$remaining = $in_len - 16;
			if ( $remaining % 16 ) { $err = 'corrupt'; return false; }
		} else {
			$head = $first . wpbn_crypto_read( $in, 36 );
			$h    = wpbn_crypto_parse_header( $head, $err );
			if ( ! $h ) return false;
			$remaining = $in_len - 52 - 32;
			if ( $remaining < 16 || $remaining % 16 ) { $err = 'corrupt'; return false; }
			$k = wpbn_crypto_derive( $password, $h['salt'], $h['iterations'] );
			if ( ! hash_equals( $k['kcv'], $h['kcv'] ) ) { $err = 'password'; return false; }
			$key = $k['enc'];
			$iv  = $h['iv'];
			$mac = hash_init( 'sha256', HASH_HMAC, $k['mac'] );
			hash_update( $mac, $head );
		}
		while ( $remaining > 0 ) {
			$n  = min( 1048576, $remaining );
			$ct = wpbn_crypto_read( $in, $n );
			if ( strlen( $ct ) !== $n ) { $err = 'corrupt'; return false; }
			$remaining -= $n;
			if ( $mac ) hash_update( $mac, $ct );
			$plain = openssl_decrypt( $ct, 'AES-256-CBC', $key, $remaining === 0 ? OPENSSL_RAW_DATA : ( OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING ), $iv );
			if ( $plain === false ) { $err = $mac ? 'corrupt' : 'legacy'; return false; }
			$iv = substr( $ct, -16 );
			if ( ! wpbn_crypto_write( $out, $plain ) ) { $err = 'io'; return false; }
		}
		if ( $mac ) {
			$tag = wpbn_crypto_read( $in, 32 );
			if ( strlen( $tag ) !== 32 || ! hash_equals( hash_final( $mac, true ), $tag ) ) { $err = 'corrupt'; return false; }
		}
		return true;
	}

	function wpbn_crypto_encrypt_file( $src, $dest, $password ) {
		$in  = @fopen( $src, 'rb' );
		$out = $in ? @fopen( $dest, 'wb' ) : false;
		$ok  = $in && $out && wpbn_crypto_encrypt_stream( $in, filesize( $src ), $out, $password );
		if ( $in ) fclose( $in );
		if ( $out ) fclose( $out );
		if ( ! $ok ) @unlink( $dest );
		return $ok;
	}

	/** Decrypts $src into $dest; $dest is removed on failure. */
	function wpbn_crypto_decrypt_file( $src, $dest, $password, &$err = null ) {
		$err = '';
		$in  = @fopen( $src, 'rb' );
		$out = $in ? @fopen( $dest, 'wb' ) : false;
		if ( ! $in || ! $out ) {
			$err = 'io';
			$ok  = false;
		} else {
			$ok = wpbn_crypto_decrypt_stream( $in, filesize( $src ), $out, $password, $err );
		}
		if ( $in ) fclose( $in );
		if ( $out ) fclose( $out );
		if ( ! $ok ) @unlink( $dest );
		return $ok;
	}

	// ── SQLite archives (Premium) ─────────────────────────────────────────
	// One salt per archive in the meta table (enc_format=2, enc_salt, enc_iterations,
	// enc_kcv). Each row keeps its own IV; v2 rows carry a 32-byte HMAC tag after the
	// ciphertext that also covers the row's position ($context), so rows cannot be
	// swapped. Archives without enc_format use v1 (SHA-256 key, no tag).

	/** Writes v2 key parameters for a new archive; returns array( meta, keys ). */
	function wpbn_crypto_sqlite_new_keys( $password ) {
		$iterations = 600000;
		$salt       = random_bytes( 16 );
		$k          = wpbn_crypto_derive( $password, $salt, $iterations );
		$meta       = array(
			'enc_format'     => '2',
			'enc_salt'       => base64_encode( $salt ),
			'enc_iterations' => (string) $iterations,
			'enc_kcv'        => base64_encode( $k['kcv'] ),
		);
		return array( $meta, array( 'v' => 2, 'enc' => $k['enc'], 'mac' => $k['mac'] ) );
	}

	/** Keys for an archive from its meta rows (key => value). v2: checks the password. */
	function wpbn_crypto_sqlite_keys( $meta, $password, &$err = null ) {
		$err = '';
		if ( ! isset( $meta['enc_format'] ) ) {
			return array( 'v' => 1, 'enc' => hash( 'sha256', (string) $password, true ), 'mac' => '' );
		}
		$salt       = base64_decode( (string) ( isset( $meta['enc_salt'] ) ? $meta['enc_salt'] : '' ), true );
		$kcv        = base64_decode( (string) ( isset( $meta['enc_kcv'] ) ? $meta['enc_kcv'] : '' ), true );
		$iterations = (int) ( isset( $meta['enc_iterations'] ) ? $meta['enc_iterations'] : 0 );
		if ( (string) $meta['enc_format'] !== '2' || strlen( (string) $salt ) !== 16 || strlen( (string) $kcv ) !== 8 || $iterations < 1000 || $iterations > 10000000 ) {
			$err = 'corrupt';
			return false;
		}
		$k = wpbn_crypto_derive( $password, $salt, $iterations );
		if ( ! hash_equals( $k['kcv'], $kcv ) ) { $err = 'password'; return false; }
		return array( 'v' => 2, 'enc' => $k['enc'], 'mac' => $k['mac'] );
	}

	/** Derived keys as a string, for multi-request restores (avoids re-deriving per request). */
	function wpbn_crypto_keys_export( $keys ) {
		return bin2hex( chr( (int) $keys['v'] ) . $keys['enc'] . $keys['mac'] );
	}

	function wpbn_crypto_keys_import( $hex ) {
		$raw = ( is_string( $hex ) && $hex !== '' && ctype_xdigit( $hex ) ) ? hex2bin( $hex ) : '';
		if ( strlen( $raw ) < 33 ) return false;
		$v = ord( $raw[0] );
		if ( $v === 2 && strlen( $raw ) !== 65 ) return false;
		return array( 'v' => $v, 'enc' => substr( $raw, 1, 32 ), 'mac' => $v === 2 ? substr( $raw, 33, 32 ) : '' );
	}

	function wpbn_crypto_row_encrypt( $keys, $data, $context, &$iv ) {
		$iv = random_bytes( 16 );
		$ct = openssl_encrypt( (string) $data, 'AES-256-CBC', $keys['enc'], OPENSSL_RAW_DATA, $iv );
		if ( $ct === false ) return false;
		if ( (int) $keys['v'] === 2 ) {
			$ct .= hash_hmac( 'sha256', $context . "\0" . $iv . $ct, $keys['mac'], true );
		}
		return $ct;
	}

	function wpbn_crypto_row_decrypt( $keys, $data, $iv, $context, &$err = null ) {
		$err = '';
		if ( ! is_string( $data ) || strlen( (string) $iv ) !== 16 ) { $err = 'corrupt'; return false; }
		if ( (int) $keys['v'] === 2 ) {
			if ( strlen( $data ) < 48 ) { $err = 'corrupt'; return false; }
			$tag  = substr( $data, -32 );
			$data = substr( $data, 0, -32 );
			if ( ! hash_equals( hash_hmac( 'sha256', $context . "\0" . $iv . $data, $keys['mac'], true ), $tag ) ) { $err = 'corrupt'; return false; }
		}
		$plain = openssl_decrypt( $data, 'AES-256-CBC', $keys['enc'], OPENSSL_RAW_DATA, $iv );
		if ( $plain === false ) $err = ( (int) $keys['v'] === 2 ) ? 'corrupt' : 'legacy';
		return $plain;
	}

	/** Row contexts — writer and every reader must build them identically. */
	function wpbn_crypto_ctx_file( $path, $is_compressed ) {
		return 'file:' . $path . ':' . ( $is_compressed ? '1' : '0' );
	}

	function wpbn_crypto_ctx_chunk( $path, $index, $is_compressed ) {
		return 'chunk:' . $path . ':' . (int) $index . ':' . ( $is_compressed ? '1' : '0' );
	}

	function wpbn_crypto_ctx_db( $index ) {
		return 'db:' . (int) $index;
	}

	/** db_dump rows store IV (16) + ciphertext (+ v2 tag) in one column. */
	function wpbn_crypto_db_chunk_decrypt( $keys, $blob, $index, &$err = null ) {
		$err = '';
		if ( ! is_string( $blob ) || strlen( $blob ) < 32 ) { $err = 'corrupt'; return false; }
		return wpbn_crypto_row_decrypt( $keys, substr( $blob, 16 ), substr( $blob, 0, 16 ), wpbn_crypto_ctx_db( $index ), $err );
	}

	/** All meta rows of a SQLite archive as key => value. */
	function wpbn_crypto_sqlite_meta( $pdo ) {
		$meta = array();
		try {
			foreach ( $pdo->query( 'SELECT key, value FROM meta' ) as $row ) {
				$meta[ $row['key'] ] = $row['value'];
			}
		} catch ( Exception $e ) {
			return array();
		}
		return $meta;
	}

	function wpbn_crypto_error_message( $err ) {
		switch ( $err ) {
			case 'password':
				return 'Wrong encryption password.';
			case 'legacy':
				return 'Decryption failed. Wrong password or corrupted backup.';
			case 'io':
				return 'Could not read or write a file while decrypting. Check disk space and permissions.';
			default:
				return 'The encrypted file is damaged or has been modified (integrity check failed).';
		}
	}
}
// ── WPBN CRYPTO CORE — END ──────────────────────────────────────────────────
