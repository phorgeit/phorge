<?php

final class PhorgeArgon2IDPasswordHasher
  extends PhabricatorPasswordHasher {

  public function getHumanReadableName() {
    return pht('Argon2id');
  }

  public function getHashName() {
    return 'argon2id';
  }

  public function getHashLength() {
    return 100;
  }

  public function canHashPasswords() {
    return defined('PASSWORD_ARGON2ID');
  }

  public function getInstallInstructions() {
    return pht('Upgrade to PHP 7.3 or newer with Argon2 support.');
  }

  public function getStrength() {
    return 3.0;
  }

  public function getHumanReadableStrength() {
    return pht('Better');
  }

  protected function getPasswordHash(PhutilOpaqueEnvelope $envelope) {
    $raw_input = $envelope->openEnvelope();

    $raw_hash = password_hash($raw_input, PASSWORD_ARGON2ID);

    return new PhutilOpaqueEnvelope($raw_hash);
  }

  protected function verifyPassword(
    PhutilOpaqueEnvelope $password,
    PhutilOpaqueEnvelope $hash) {

    return password_verify($password->openEnvelope(), $hash->openEnvelope());
  }

}
