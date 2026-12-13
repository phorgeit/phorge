<?php

final class PhabricatorFlagListController extends PhabricatorFlagController {

  public function handleRequest(AphrontRequest $request) {
    return id(new PhabricatorFlagSearchEngine())
      ->setController($this)
      ->buildResponse();
  }

}
