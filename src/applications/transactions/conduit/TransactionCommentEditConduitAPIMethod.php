<?php

final class TransactionCommentEditConduitAPIMethod
  extends ConduitAPIMethod {

  public function getAPIMethodName() {
    return 'transaction.comment.edit';
  }

  public function getMethodDescription() {
    return pht('Edit the text of an existing comment.');
  }

  protected function newDocumentationPages(PhabricatorUser $viewer) {
    $markup = pht(<<<EOREMARKUP
Replace the text of a comment, as editing it in the web UI does. The previous
text is kept in the comment's edit history.

Identify the comment by the PHID of its transaction. To find it, call
`transaction.search` with the object the comment is on (like `T123`) as
`objectIdentifier`: each transaction in the result has a `phid`, and comments
have the `type` `comment`. Other transactions with text, like inline comments
on a revision, can not be edited with this method.

You can only edit comments you are allowed to edit in the web UI, which
normally means comments you wrote, on objects which are not locked. Comments
which were signed with MFA can not be edited with this method, because
editing them requires signing the edit with MFA too. Use the web UI for
those.

To remove a comment, use the web UI.

To add a comment, use the edit method of the object's application, like
`maniphest.edit` or `differential.revision.edit`. Most of them accept a
`comment` transaction.
EOREMARKUP
      );

    $markup = $this->newRemarkupDocumentationView($markup);

    return array(
      $this->newDocumentationBoxPage($viewer, pht('Method Details'), $markup)
        ->setAnchor('details'),
    );
  }

  protected function defineParamTypes() {
    return array(
      'transactionPHID' => 'required phid',
      'content' => 'required string',
    );
  }

  protected function defineReturnType() {
    return 'map<string, wild>';
  }

  protected function defineErrorTypes() {
    return array(
      'ERR-INVALID-TRANSACTION-PHID' => pht(
        'Specified "%s" does not exist.',
        'transactionPHID'),
      'ERR-NO-COMMENT' => pht(
        'The specified transaction is not a comment.'),
      'ERR-COMMENT-REMOVED' => pht(
        'The comment has been removed, and can not be edited.'),
      'ERR-EMPTY-CONTENT' => pht(
        '"%s" must not be empty. To remove a comment, use the web UI.',
        'content'),
      'ERR-LOCKED' => pht(
        'The conversation is locked, so its comments can not be edited.'),
      'ERR-MFA-REQUIRED' => pht(
        'The comment was signed with MFA, so it can only be edited in the '.
        'web UI.'),
    );
  }

  protected function execute(ConduitAPIRequest $request) {
    $viewer = $request->getUser();

    $content = $request->getValue('content');
    if (!phutil_nonempty_string($content)) {
      throw new ConduitException('ERR-EMPTY-CONTENT');
    }

    $xaction = id(new PhabricatorObjectQuery())
      ->setViewer($viewer)
      ->withPHIDs(array($request->getValue('transactionPHID')))
      ->withTypes(array(
        PhabricatorApplicationTransactionTransactionPHIDType::TYPECONST,
      ))
      ->executeOne();
    if (!$xaction) {
      throw new ConduitException('ERR-INVALID-TRANSACTION-PHID');
    }

    // Edit only comments, like the web UI. Other transactions can have a
    // comment too, like inline comments, but a new version of those would
    // lose the rest of their data, like the file and line they are on.
    $type_comment = PhabricatorTransactions::TYPE_COMMENT;
    $is_comment = ($xaction->getTransactionType() === $type_comment);
    if (!$is_comment || !$xaction->getComment()) {
      throw new ConduitException('ERR-NO-COMMENT');
    }

    if ($xaction->getComment()->getIsRemoved()) {
      throw new ConduitException('ERR-COMMENT-REMOVED');
    }

    $can_interact = PhabricatorPolicyFilter::canInteract(
      $viewer,
      $xaction->getObject());
    if (!$can_interact) {
      throw new ConduitException('ERR-LOCKED');
    }

    // An edit to a comment signed with MFA must be signed with MFA as well,
    // which needs an interactive session.
    if ($xaction->getIsMFATransaction()) {
      throw new ConduitException('ERR-MFA-REQUIRED');
    }

    $comment = $xaction->getApplicationTransactionCommentObject();
    $comment->setContent($content);

    id(new PhabricatorApplicationTransactionCommentEditor())
      ->setActor($viewer)
      ->setContentSource($request->newContentSource())
      ->applyEdit($xaction, $comment);

    return array(
      'transactionPHID' => $xaction->getPHID(),
      'commentVersion' => (int)$xaction->getCommentVersion(),
    );
  }

}
