<?php

final class PhabricatorEditEngineProfileMenuItem
  extends PhabricatorProfileMenuItem {

  const MENUITEMKEY = 'editengine';

  const FIELD_FORM = 'formKey';

  private $form;

  public function getMenuItemTypeIcon() {
    return 'fa-plus';
  }

  public function getMenuItemTypeName() {
    return pht('Form');
  }

  public function canAddToObject($object) {
    return true;
  }

  public function attachForm(PhabricatorEditEngineConfiguration $form) {
    $this->form = $form;
    return $this;
  }

  /**
   * @return PhabricatorEditEngineConfiguration|null
   */
  public function getForm() {
    return $this->form;
  }

  /**
   * Get the items shown in a menu (for example the top bar Favorites dropdown,
   * the frontpage sidebar on the left, etc.) Also attach corresponding forms
   * to menu items.
   *
   * @param array<PhabricatorProfileMenuItemConfiguration> $items
   */
  public function willGetMenuItemViewList(array $items) {
    $viewer = $this->getViewer();
    $forms = id(new PhabricatorEditEngineConfigurationQuery())
      ->setViewer($viewer)
      ->withIsDisabled(false)
      ->execute();
    $form_engines = mgroup($forms, 'getEngineKey');
    $form_ids = $forms;

    $builtin_map = array();
    foreach ($form_engines as $engine_key => $form_engine) {
      $builtin_map[$engine_key] = mpull($form_engine, null, 'getBuiltinKey');
    }

    foreach ($items as $item) {
      $key = $item->getMenuItemProperty(self::FIELD_FORM);
      list($engine_key, $form_key) = PhabricatorEditEngine::splitFullKey($key);

      if (ctype_digit($form_key)) {
        $form = idx($form_ids, $form_key, null);
        $item->getMenuItem()->attachForm($form);
      } else if (isset($builtin_map[$engine_key][$form_key])) {
        $form = $builtin_map[$engine_key][$form_key];
        $item->getMenuItem()->attachForm($form);
      }
    }
  }

  public function getDisplayName(
    PhabricatorProfileMenuItemConfiguration $config) {
    $form = $this->getForm();
    if (!$form) {
      return pht('(Restricted/Invalid Form)');
    }
    $name = $this->getName($config);
    if (phutil_nonempty_string($name)) {
      return $name;
    } else {
      return $form->getName();
    }
  }

  /**
   * @return array{0: PhabricatorDatasourceEditField,
   *   1: PhabricatorTextEditField}
   */
  public function buildEditEngineFields(
    PhabricatorProfileMenuItemConfiguration $config) {
    return array(
      id(new PhabricatorDatasourceEditField())
        ->setKey(self::FIELD_FORM)
        ->setLabel(pht('Form'))
        ->setIsRequired(true)
        ->setDatasource(new PhabricatorEditEngineDatasource())
        ->setSingleValue($config->getMenuItemProperty(self::FIELD_FORM)),
      id(new PhabricatorTextEditField())
        ->setKey('name')
        ->setLabel(pht('Name'))
        ->setValue($this->getName($config)),
    );
  }

  private function getName(
    PhabricatorProfileMenuItemConfiguration $config) {
    return $config->getMenuItemProperty('name');
  }

  protected function newMenuItemViewList(
    PhabricatorProfileMenuItemConfiguration $config) {

    $form = $this->getForm();
    if (!$form) {
      return array();
    }

    $icon = $form->getIcon();
    $name = $this->getDisplayName($config);

    $uri = $form->getCreateURI();
    if ($uri === null) {
      return array();
    }

    $item = $this->newItemView()
      ->setURI($uri)
      ->setName($name)
      ->setIcon($icon);

    return array(
      $item,
    );
  }

  public function validateTransactions(
    PhabricatorProfileMenuItemConfiguration $config,
    $field_key,
    $value,
    array $xactions) {

    $viewer = $this->getViewer();
    $errors = array();

    if ($field_key === self::FIELD_FORM) {
      if ($this->isEmptyTransaction($value, $xactions)) {
       $errors[] = $this->newRequiredError(
         pht('You must choose a form.'),
         $field_key);
      }

      foreach ($xactions as $xaction) {
        $new = $xaction['new'];

        if (!$new || $new === $value) {
          continue;
        }

        list($engine_key, $form_key) = PhabricatorEditEngine::splitFullKey(
          $new);

        $forms = id(new PhabricatorEditEngineConfigurationQuery())
          ->setViewer($viewer)
          ->withEngineKeys(array($engine_key))
          ->withIdentifiers(array($form_key))
          ->execute();
        if (!$forms) {
          $errors[] = $this->newInvalidError(
            pht(
              'Form "%s" is not a valid form which you have permission to '.
              'see.',
              $new),
            $xaction['xaction']);
        }
      }
    }

    return $errors;
  }

}
