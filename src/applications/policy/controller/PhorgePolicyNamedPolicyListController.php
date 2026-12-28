<?php

final class PhorgePolicyNamedPolicyListController
  extends PhabricatorNamedPolicyController {

 public function handleRequest(AphrontRequest $request) {
    return id(new PhorgeNamedPolicySearchEngine())
      ->setController($this)
      ->buildResponse();
  }

  protected function buildApplicationCrumbs() {
    $crumbs = parent::buildApplicationCrumbs();

    id(new PhorgeNamedPolicyEditEngine())
      ->setViewer($this->getViewer())
      ->addActionToCrumbs($crumbs);

    return $crumbs;
  }

}
