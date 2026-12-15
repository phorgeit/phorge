<?php

/**
 * Data structure representing a raw public key.
 */
final class PhabricatorAuthSSHPublicKey extends Phobject {

  private $type;
  private $body;
  private $comment;

  private function __construct() {
    // <internal>
  }

  public static function newFromStoredKey(PhabricatorAuthSSHKey $key) {
    $public_key = new self();
    $public_key->type = $key->getKeyType();
    $public_key->body = $key->getKeyBody();
    $public_key->comment = $key->getKeyComment();

    return $public_key;
  }

  public static function newFromRawKey($entire_key) {
    $error = self::validateRawKey($entire_key);

    if ($error !== null) {
      throw new Exception($error);
    }

    $entire_key = trim($entire_key);
    $parts = str_replace("\n", '', $entire_key);

    // The third field (the comment) can have spaces in it, so split this
    // into a maximum of three parts.
    $parts = preg_split('/\s+/', $parts, 3);

    if (count($parts) === 2) {
      // Add an empty comment part.
      $parts[] = '';
    }

    list($type, $body, $comment) = $parts;

    $public_key = new self();
    $public_key->type = $type;
    $public_key->body = $body;
    $public_key->comment = $comment;

    return $public_key;
  }

  public function getType() {
    return $this->type;
  }

  public function getBody() {
    return $this->body;
  }

  public function getComment() {
    return $this->comment;
  }

  public function getHash() {
    $body = $this->getBody();
    $body = trim($body);
    $body = rtrim($body, '=');
    return PhabricatorHash::digestForIndex($body);
  }

  public function getEntireKey() {
    $key = $this->type.' '.$this->body;
    if (phutil_nonempty_string($this->comment)) {
      $key = $key.' '.$this->comment;
    }
    return $key;
  }

  public function toPKCS8() {
    $entire_key = $this->getEntireKey();
    $cache_key = $this->getPKCS8CacheKey($entire_key);

    $cache = PhabricatorCaches::getImmutableCache();
    $pkcs8_key = $cache->getKey($cache_key);
    if ($pkcs8_key) {
      return $pkcs8_key;
    }

    $tmp = new TempFile();
    Filesystem::writeFile($tmp, $this->getEntireKey());
    try {
      list($pkcs8_key) = execx(
        'ssh-keygen -e -m PKCS8 -f %s',
        $tmp);
    } catch (CommandException $ex) {
      throw new Exception(
        pht(
          'Failed to convert public key into PKCS8 format. If you are '.
          'developing on OSX, you may be able to use `%s` '.
          'to work around this issue. %s',
          'bin/auth cache-pkcs8',
          $ex->getMessage()),
        0,
        $ex);
    } finally {
      unset($tmp);
    }

    $cache->setKey($cache_key, $pkcs8_key);

    return $pkcs8_key;
  }

  public function forcePopulatePKCS8Cache($pkcs8_key) {
    $entire_key = $this->getEntireKey();
    $cache_key = $this->getPKCS8CacheKey($entire_key);

    $cache = PhabricatorCaches::getImmutableCache();
    $cache->setKey($cache_key, $pkcs8_key);
  }

  private function getPKCS8CacheKey($entire_key) {
    return 'pkcs8:'.PhabricatorHash::digestForIndex($entire_key);
  }

  /**
   * Validate a raw public SSH key.
   *
   * @param string $entire_key
   * @return string|null Error message, or null if key is valid and acceptable
   */
  public static function validateRawKey($entire_key) {
    $entire_key = trim($entire_key);

    if (!phutil_nonempty_string($entire_key)) {
      return pht('No public key was provided.');
    }

    $parts = str_replace("\n", '', $entire_key);
    $parts = preg_split('/\s+/', $parts, 3);

    if (phutil_preg_match('/private\s*key/i', $entire_key)) {
      return pht('Provide a public key, not a private key!');
    }

    if (count($parts) === 1) {
      return pht('Provided public key is not properly formatted.');
    }

    // The only goal is to prevent user error by nonsense input.
    // This is just a meaningful subset from 'ssh -Q key'.
    $recognized_keys = array(
      'ssh-dsa',
      'ssh-dss',
      'ssh-rsa',
      'ssh-ed25519',
      'ssh-mldsa44-ed25519',
      'sk-ssh-ed25519@openssh.com',
      'sk-ecdsa-sha2-nistp256@openssh.com',
      'ecdsa-sha2-nistp256',
      'ecdsa-sha2-nistp384',
      'ecdsa-sha2-nistp521',
    );

    $type = $parts[0];

    if (!in_array($type, $recognized_keys)) {
      $type_list = implode(', ', $recognized_keys);

      return pht(
        'Public key type should be one of: %s',
        $type_list);
    }

    return self::validateStrength($entire_key, $type);
  }

  /**
   * Validate potential key type and bit strength requirements.
   *
   * @param string $entire_key Full key
   * @param string $type Key type
   * @return string|null Error message, or null if key is strong enough
   */
  private static function validateStrength($entire_key, $type) {
    $tmp = new TempFile();
    Filesystem::writeFile($tmp, $entire_key);
    try {
      list($fingerprint) = execx(
        'ssh-keygen -l -f %s',
        $tmp);
    } catch (CommandException $ex) {
      return pht('Key is not properly formatted.');
    } finally {
      unset($tmp);
    }

    $required_bits = self::getRequiredBitStrength($type);

    if ($required_bits === null) {
      return;
    }

    if ($required_bits === PHP_INT_MAX) {
      return pht(
        'Key uses the disallowed insecure algorithm "%s".',
        $type);
    }


    list($bit_strength) = explode(' ', $fingerprint);
    $bit_strength = (int)$bit_strength;

    if ($bit_strength < $required_bits) {
      return pht(
        'Key has %d bits. Keys with the type "%s" are '.
        'required to have at least %d bits.',
        $bit_strength,
        $type,
        $required_bits);
    }

    return null;
  }

  /**
   * Get the minimum required key size strength in bits for a given key type.
   * Returns null when the key type is not listed.
   *
   * @param string Key type / algorithm
   * @return int|null
   */
  private static function getRequiredBitStrength(string $type) {
    switch ($type) {
      case 'ssh-rsa':
        return 3072;
      case 'ssh-ed25519':
        // Fixed length anyway, so kind of moot.
        return 256;
      // OpenSSH disabled DSA by default in version 7.0 (2015).
      case 'ssh-dsa':
      case 'ssh-dss':
        return PHP_INT_MAX;
      default:
        return null;
    }
  }

}
