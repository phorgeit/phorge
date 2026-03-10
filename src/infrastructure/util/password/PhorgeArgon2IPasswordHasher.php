<?php

final class PhorgeArgon2IPasswordHasher
  extends PhabricatorPasswordHasher {

  public function getHumanReadableName() {
    return pht('Argon2i');
  }

  public function getHashName() {
    return 'argon2i';
  }

  public function getHashLength() {
    return 100;
  }

  public function canHashPasswords() {
    return defined('PASSWORD_ARGON2I');
  }

  public function getInstallInstructions() {
    return pht('Upgrade to PHP 7.2 or newer with Argon2 support.');
  }

  public function getStrength() {
    return 2.5;
  }

  public function getHumanReadableStrength() {
    return pht('Slightly better');
  }

  protected function getPasswordHash(PhutilOpaqueEnvelope $envelope) {
    $raw_input = $envelope->openEnvelope();

    $raw_hash = password_hash($raw_input, PASSWORD_ARGON2I);

    return new PhutilOpaqueEnvelope($raw_hash);
  }

  protected function verifyPassword(
    PhutilOpaqueEnvelope $password,
    PhutilOpaqueEnvelope $hash) {

    return password_verify($password->openEnvelope(), $hash->openEnvelope());
  }

}
