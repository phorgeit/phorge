<?php

final class PassphraseCredentialListController extends PassphraseController {

  public function shouldAllowPublic() {
    return true;
  }

  public function handleRequest(AphrontRequest $request) {
    return id(new PassphraseCredentialSearchEngine())
      ->setController($this)
      ->buildResponse();
  }

}
