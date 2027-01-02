<?php

final class PhamePostListController extends PhamePostController {

  public function shouldAllowPublic() {
    return true;
  }

  public function handleRequest(AphrontRequest $request) {
    return id(new PhamePostSearchEngine())
      ->setController($this)
      ->buildResponse();
  }

}
