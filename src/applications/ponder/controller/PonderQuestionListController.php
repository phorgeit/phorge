<?php

final class PonderQuestionListController extends PonderController {

  public function shouldAllowPublic() {
    return true;
  }

  public function handleRequest(AphrontRequest $request) {
    return id(new PonderQuestionSearchEngine())
      ->setController($this)
      ->buildResponse();
  }

}
