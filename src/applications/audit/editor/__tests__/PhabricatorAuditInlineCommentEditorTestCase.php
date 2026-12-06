<?php

final class PhabricatorAuditInlineCommentEditorTestCase
  extends PhabricatorTestCase {

  protected function getPhabricatorTestCaseConfiguration() {
    return array(
      self::PHABRICATOR_TESTCONFIG_BUILD_STORAGE_FIXTURES => true,
    );
  }

  public function testPublishingClearsEditingState() {
    $author = $this->generateNewTestUser();
    $commit = $this->newCommit($author);

    $inline = $this->newInline($commit, $author)
      ->setIsEditing(true)
      ->setContent('Initial text.')
      ->save();

    $this->publishInlines($commit, $author);

    $comment = $inline
      ->getStorageObject()
      ->reload();

    $this->assertFalse($comment->getAttribute('editing'));
  }

  private function newCommit(PhabricatorUser $author) {
    $repository = PhabricatorRepository::initializeNewRepository($author)
      ->setVersionControlSystem(PhabricatorRepositoryType::REPOSITORY_TYPE_GIT)
      ->setName('Test Repository')
      ->save();

    $commit = id(new PhabricatorRepositoryCommit())
      ->setRepositoryID($repository->getID())
      ->setCommitIdentifier(str_repeat('a', 40))
      ->setEpoch(time())
      ->setAuthorPHID($author->getPHID())
      ->setSummary('Test commit')
      ->save();

    id(new PhabricatorRepositoryCommitData())
      ->setCommitID($commit->getID())
      ->setCommitMessage('Test commit')
      ->save();

    return $commit->attachRepository($repository)->attachAudits(array());
  }

  private function newInline(
    PhabricatorRepositoryCommit $commit,
    PhabricatorUser $actor) {

    return id(new PhabricatorAuditInlineComment())
      ->setAuthorPHID($actor->getPHID())
      ->setCommitPHID($commit->getPHID())
      ->setPathID(1)
      ->setIsNewFile(1)
      ->setLineNumber(1)
      ->setLineLength(0);
  }

  private function newInlineTransactions(
    PhabricatorRepositoryCommit $commit,
    PhabricatorUser $actor) {

    return $this->newEditor($actor)
      ->newAutomaticInlineTransactions(
        $commit,
        PhorgeAuditCommitInlineCommentTransaction::TRANSACTIONTYPE,
        new DiffusionDiffInlineCommentQuery());
  }

  private function publishInlines(
    PhabricatorRepositoryCommit $commit,
    PhabricatorUser $actor) {

    $xactions = $this->newInlineTransactions($commit, $actor);
    $this->assertTrue((bool)$xactions);

    $this->newEditor($actor)->applyTransactions($commit, $xactions);
  }

  private function newEditor(PhabricatorUser $actor) {
    return id(new PhabricatorAuditEditor())
      ->setActor($actor)
      ->setContentSource($this->newContentSource())
      ->setIsSilent(true);
  }

}
