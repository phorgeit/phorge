<?php

/**
 * Render the Phorge logo in the top bar
 */
final class PhorgeLogoMainMenuBarExtension
  extends PhabricatorMainMenuBarExtension {

  const MAINMENUBARKEY = 'logo';

  public function isExtensionEnabledForViewer(PhabricatorUser $viewer) {
    return true;
  }

  public function shouldRequireFullSession() {
    return false;
  }

  public function getExtensionOrder() {
    return 200;
  }

  public function buildMainMenus() {
    $logo_style = array();
    $custom_header = PhabricatorCustomLogoConfigType::getLogoImagePHID();
    if ($custom_header) {
      $viewer = $this->getViewer();
      $logo_uri = PhabricatorCustomLogoConfigType::getLogoURI($viewer);
      $logo_style[] = 'background-size: 40px 40px;';
      $logo_style[] = 'background-position: 0 0;';
      $logo_style[] = 'background-image: url('.$logo_uri.')';
    }

    $logo_node = phutil_tag(
      'span',
      array(
        'class' => 'phabricator-main-menu-project-logo',
        'style' => implode(' ', $logo_style),
      ));

    $wordmark_text = PhabricatorCustomLogoConfigType::getLogoWordmark();
    if (!phutil_nonempty_string($wordmark_text)) {
      $wordmark_text = PlatformSymbols::getPlatformServerName();
    }

    $wordmark_node = phutil_tag(
      'span',
      array(
        'class' => 'phabricator-wordmark',
      ),
      $wordmark_text);

    return array(
      phutil_tag(
        'a',
        array(
          'class' => 'phabricator-main-menu-brand',
          'href'  => '/',
        ),
        array(
          javelin_tag(
            'span',
            array(
              'aural' => true,
            ),
            pht('Home')),
          $logo_node,
          $wordmark_node,
        )),
    );
  }

}
