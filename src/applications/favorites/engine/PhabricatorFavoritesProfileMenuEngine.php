<?php

final class PhabricatorFavoritesProfileMenuEngine
  extends PhabricatorProfileMenuEngine {

  protected function isMenuEngineConfigurable() {
    return true;
  }

  public function getItemURI($path) {
    return "/favorites/menu/{$path}";
  }

  /**
   * Attach forms to menu items shown in top bar Favorites dropdown displayed
   * for a logged-in user.
   */
  protected function getBuiltinProfileItems($object) {
    $items = array();
    $viewer = $this->getViewer();

    $engines = id(new PhabricatorEditEngineQuery())
      ->setViewer($this->getViewer())
      ->execute();

    $engines = msortv($engines, 'getQuickCreateOrderVector');

    foreach ($engines as $engine) {
      foreach ($engine->getDefaultQuickCreateFormKeys() as $form_key) {
        $form_hash = PhabricatorHash::digestForIndex($form_key);
        $builtin_key = "editengine.form({$form_hash})";

        $properties = array(
          'name' => null,
          'formKey' => $form_key,
        );

        $items[] = $this->newItem()
          ->setBuiltinKey($builtin_key)
          ->setMenuItemKey(PhabricatorEditEngineProfileMenuItem::MENUITEMKEY)
          ->setMenuItemProperties($properties);
      }
    }

    if (PhabricatorApplication::isClassInstalledForViewer(
        PhabricatorFlagsApplication::class,
        $viewer)) {
      $items[] = $this->newFlagsItem();
    }
    $items[] = $this->newDividerItem('tail');
    $items[] = $this->newManageItem()
      ->setMenuItemProperty('name', pht('Edit Favorites'));

    return $items;
  }

}
