<?php

final class PhabricatorConduitTokenHandshakeController
  extends PhabricatorConduitController {

  public function handleRequest(AphrontRequest $request) {
    $viewer = $request->getViewer();

    $token_name = $request->getStr('name', '');
    $token_name = trim($token_name);

    id(new PhabricatorAuthSessionEngine())->requireHighSecuritySession(
      $viewer,
      $request,
      '/');

    $unguarded = AphrontWriteGuard::beginScopedUnguardedWrites();
      $token = PhabricatorConduitToken::initializeNewToken(
        $viewer->getPHID(),
        PhabricatorConduitToken::TYPE_COMMANDLINE);
      if ($token_name !== '') {
        $token->setTokenName($token_name);
      }
      $token->save();
    unset($unguarded);

    Javelin::initBehavior('select-on-click');
    $form = id(new AphrontFormView())
      ->setUser($viewer)
      ->appendRemarkupInstructions(
        pht(
          'Copy-paste the API Token below to grant access to your account.'))
      ->appendChild(
        id(new AphrontFormTextControl())
          ->setLabel(pht('API Token'))
          ->setReadOnly(true)
          ->setSigil('select-on-click')
          ->setHasCopyButton(true)
          ->setValue($token->getToken()))
      ->appendChild(
        id(new AphrontFormTextControl())
          ->setLabel(pht('Token Name'))
          ->setReadOnly(true)
          ->setValue($token->getTokenName()))
      ->appendRemarkupInstructions(
        pht(
          'This will authorize the requesting script to act on your behalf '.
          'permanently, like giving the script your account password.'))
      ->appendRemarkupInstructions(
        pht(
          'You can rename or later revoke this token in '.
          '{nav icon=wrench,name=Settings > Conduit API Tokens}.'));

    return $this->newDialog()
      ->setTitle(pht('Grant Account Access'))
      ->setWidth(AphrontDialogView::WIDTH_FULL)
      ->appendForm($form)
      ->addCancelButton('/');
  }

}
