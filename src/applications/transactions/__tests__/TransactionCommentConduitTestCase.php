<?php

final class TransactionCommentConduitTestCase extends PhabricatorTestCase {

  protected function getPhabricatorTestCaseConfiguration() {
    return array(
      self::PHABRICATOR_TESTCONFIG_BUILD_STORAGE_FIXTURES => true,
    );
  }

  public function testEditComment() {
    $author = $this->generateNewTestUser();
    $task = $this->newTask($author);
    $xaction = $this->newComment($author, $task, 'Original text.');

    $result = $this->callConduit(
      $author,
      'transaction.comment.edit',
      array(
        'transactionPHID' => $xaction->getPHID(),
        'content' => 'Edited text.',
      ));

    $this->assertEqual(2, $result['commentVersion']);

    // The previous text is kept in the edit history.
    $comments = $this->searchComments($author, $task, $xaction);
    $this->assertEqual(
      array(
        2 => 'Edited text.',
        1 => 'Original text.',
      ),
      ipull(ipull($comments, 'content', 'version'), 'raw'));
  }

  public function testEditCommentErrors() {
    $author = $this->generateNewTestUser();
    $other = $this->generateNewTestUser();
    $task = $this->newTask($author);
    $xaction = $this->newComment($author, $task, 'Original text.');

    $this->assertConduitError(
      'ERR-EMPTY-CONTENT',
      $author,
      'transaction.comment.edit',
      array(
        'transactionPHID' => $xaction->getPHID(),
        'content' => '',
      ));

    $this->assertConduitError(
      'ERR-INVALID-TRANSACTION-PHID',
      $author,
      'transaction.comment.edit',
      array(
        'transactionPHID' => $task->getPHID(),
        'content' => 'Edited text.',
      ));

    $title_xaction = $this->newTitleChange($author, $task, pht('New Title'));

    $this->assertConduitError(
      'ERR-NO-COMMENT',
      $author,
      'transaction.comment.edit',
      array(
        'transactionPHID' => $title_xaction->getPHID(),
        'content' => 'Edited text.',
      ));

    // Other transactions can have a comment too, like an inline comment on a
    // revision. Only comments can be edited.
    $commented_title_xaction = $this->newTitleChange(
      $author,
      $task,
      pht('Another Title'),
      'Comment on a title change.');

    $this->assertConduitError(
      'ERR-NO-COMMENT',
      $author,
      'transaction.comment.edit',
      array(
        'transactionPHID' => $commented_title_xaction->getPHID(),
        'content' => 'Edited text.',
      ));

    // Only the author of a comment may edit it.
    $this->assertPolicyError(
      $other,
      'transaction.comment.edit',
      array(
        'transactionPHID' => $xaction->getPHID(),
        'content' => 'Edited text.',
      ));

    // Editing a comment signed with MFA needs an MFA prompt.
    $signed_xaction = $this->newComment($author, $task, 'Signed text.');
    $signed_xaction->setIsMFATransaction(true)->save();

    $this->assertConduitError(
      'ERR-MFA-REQUIRED',
      $author,
      'transaction.comment.edit',
      array(
        'transactionPHID' => $signed_xaction->getPHID(),
        'content' => 'Edited text.',
      ));
  }

  public function testEditCommentOnLockedTask() {
    $env = PhabricatorEnv::beginScopedEnv();
    $env->overrideEnvConfig(
      'maniphest.statuses',
      $this->newStatusConfigWithLockedStatus());

    $author = $this->generateNewTestUser();
    $task = $this->newTask($author);
    $xaction = $this->newComment($author, $task, 'Original text.');

    $task->setStatus('locked')->save();

    $this->assertConduitError(
      'ERR-LOCKED',
      $author,
      'transaction.comment.edit',
      array(
        'transactionPHID' => $xaction->getPHID(),
        'content' => 'Edited text.',
      ));
  }

  private function newTask(PhabricatorUser $author) {
    return ManiphestTask::initializeNewTask($author)
      ->setTitle(pht('Comment Test Task'))
      ->setViewPolicy(PhabricatorPolicies::getMostOpenPolicy())
      ->save();
  }

  private function newComment(
    PhabricatorUser $author,
    ManiphestTask $task,
    $content) {

    return $this->applyTransaction(
      $author,
      $task,
      id(new ManiphestTransaction())
        ->setTransactionType(PhabricatorTransactions::TYPE_COMMENT)
        ->attachComment(
          id(new ManiphestTransactionComment())
            ->setContent($content)));
  }

  private function newTitleChange(
    PhabricatorUser $author,
    ManiphestTask $task,
    $title,
    $comment = null) {

    $xaction = id(new ManiphestTransaction())
      ->setTransactionType(ManiphestTaskTitleTransaction::TRANSACTIONTYPE)
      ->setNewValue($title);

    if ($comment !== null) {
      $xaction->attachComment(
        id(new ManiphestTransactionComment())
          ->setContent($comment));
    }

    return $this->applyTransaction($author, $task, $xaction);
  }

  private function applyTransaction(
    PhabricatorUser $actor,
    ManiphestTask $task,
    ManiphestTransaction $xaction) {

    id(new ManiphestTransactionEditor())
      ->setActor($actor)
      ->setContentSource($this->newContentSource())
      ->applyTransactions($task, array($xaction));

    return $xaction;
  }

  private function newStatusConfigWithLockedStatus() {
    $statuses = PhabricatorEnv::getEnvConfig('maniphest.statuses');

    $statuses['locked'] = array(
      'name' => pht('Locked'),
      'closed' => true,
      'locked' => ManiphestTaskStatus::LOCKED_COMMENTS,
    );

    return $statuses;
  }

  private function searchComments(
    PhabricatorUser $viewer,
    ManiphestTask $task,
    ManiphestTransaction $xaction) {

    $result = $this->callConduit(
      $viewer,
      'transaction.search',
      array(
        'objectIdentifier' => $task->getPHID(),
        'constraints' => array(
          'phids' => array($xaction->getPHID()),
        ),
      ));

    $data = head($result['data']);

    return $data['comments'];
  }

  private function callConduit(
    PhabricatorUser $user,
    $method,
    array $params) {

    return id(new ConduitCall($method, $params))
      ->setUser($user)
      ->execute();
  }

  private function assertConduitError(
    $code,
    PhabricatorUser $user,
    $method,
    array $params) {

    $caught = null;
    try {
      $this->callConduit($user, $method, $params);
    } catch (ConduitException $ex) {
      $caught = $ex;
    }

    $this->assertTrue(
      ($caught instanceof ConduitException),
      pht('Expected "%s" to fail with "%s".', $method, $code));
    $this->assertEqual($code, $caught->getMessage());
  }

  private function assertPolicyError(
    PhabricatorUser $user,
    $method,
    array $params) {

    $caught = null;
    try {
      $this->callConduit($user, $method, $params);
    } catch (PhabricatorPolicyException $ex) {
      $caught = $ex;
    }

    $this->assertTrue(
      ($caught instanceof PhabricatorPolicyException),
      pht('Expected "%s" to fail with a policy exception.', $method));
  }

}
