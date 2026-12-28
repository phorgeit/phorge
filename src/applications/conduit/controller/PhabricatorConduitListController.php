<?php

final class PhabricatorConduitListController
  extends PhabricatorConduitController {

  public function shouldAllowPublic() {
    return true;
  }

  public function handleRequest(AphrontRequest $request) {
    return id(new PhabricatorConduitSearchEngine())
      ->setController($this)
      ->buildResponse();
  }

}
