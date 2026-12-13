<?php

final class PhabricatorApplicationsListController
  extends PhabricatorApplicationsController {

  public function shouldAllowPublic() {
    return true;
  }

  public function handleRequest(AphrontRequest $request) {
    return id(new PhabricatorAppSearchEngine())
      ->setController($this)
      ->buildResponse();
  }

}
