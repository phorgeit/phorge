<?php

final class PhrictionListController
  extends PhrictionController {

  public function shouldAllowPublic() {
    return true;
  }

  public function handleRequest(AphrontRequest $request) {
    return id(new PhrictionDocumentSearchEngine())
      ->setController($this)
      ->buildResponse();
  }

}
