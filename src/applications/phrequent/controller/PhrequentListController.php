<?php

final class PhrequentListController extends PhrequentController {

  private $queryKey;

  public function shouldAllowPublic() {
    return true;
  }

  public function willProcessRequest(array $data) {
    $this->queryKey = idx($data, 'queryKey');
  }

  public function processRequest() {
    return id(new PhrequentSearchEngine())
      ->setController($this)
      ->buildResponse();
  }

}
