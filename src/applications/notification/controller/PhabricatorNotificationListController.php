<?php

final class PhabricatorNotificationListController
  extends PhabricatorNotificationController {

  public function handleRequest(AphrontRequest $request) {
    return id(new PhabricatorNotificationSearchEngine())
      ->setController($this)
      ->buildResponse();
  }

}
