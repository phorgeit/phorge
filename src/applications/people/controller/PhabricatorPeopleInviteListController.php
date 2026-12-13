<?php

final class PhabricatorPeopleInviteListController
  extends PhabricatorPeopleInviteController {

  public function handleRequest(AphrontRequest $request) {
    $this->requireApplicationCapability(
      PeopleCreateUsersCapability::CAPABILITY);

    return id(new PhabricatorAuthInviteSearchEngine())
      ->setController($this)
      ->buildResponse();
  }

  protected function buildApplicationCrumbs() {
    $crumbs = parent::buildApplicationCrumbs();

    $can_invite = $this->hasApplicationCapability(
      PeopleCreateUsersCapability::CAPABILITY);
    $crumbs->addAction(
      id(new PHUIListItemView())
        ->setName(pht('Invite Users'))
        ->setHref($this->getApplicationURI('invite/send/'))
        ->setIcon('fa-plus-square')
        ->setDisabled(!$can_invite)
        ->setWorkflow(!$can_invite));

    return $crumbs;
  }

}
