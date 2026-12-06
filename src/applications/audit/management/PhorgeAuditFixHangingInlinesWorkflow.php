<?php

final class PhorgeAuditFixHangingInlinesWorkflow
  extends PhabricatorAuditManagementWorkflow {

  protected function didConstruct() {
    $this
      ->setName('fix-inlines')
      ->setSynopsis(
        pht(
          'Fix inlines that are wrongly marked for Editing. See %s.',
          'https://we.phorge.it/T16848'));
  }

  public function execute(PhutilArgumentParser $args) {
    $console = PhutilConsole::getConsole();

    $viewer = $this->getViewer();

    $query = id(new DiffusionDiffInlineCommentQuery())
      ->setViewer($viewer)
      ->setOrder('newest')
      ->withPublishedComments(true); // transactionPHID != null

    $iterator = id(new PhabricatorQueryIterator($query));

    $scanned = 0;
    $fixed = 0;
    /** @var PhabricatorAuditTransactionComment $inline */
    foreach ($iterator as $inline) {
      $scanned += 1;
      if ($scanned % 10 == 0) {
        $console->writeOut(pht('Scanned %d records...'."\n", $scanned));
      }
      $editing = $inline->getAttribute('editing');
      if (!$editing) {
        continue;
      }

      $id = $inline->getID();
      $phid = $inline->getPHID();
      $xaction = $inline->getTransactionPHID();

      if (!$xaction) {
        continue;
      }

      $console->writeOut(
        pht(
          'Fixing: Comment %s / %s, published at %s'."\n",
          $id,
          $phid,
          $xaction));
      $inline
        ->setAttribute('editing', false)
        ->save();
      $fixed += 1;
    }

    $console->writeOut(
      pht(
        'Done. Scanned %d records, fixed %d.'."\n",
        $scanned,
        $fixed));
  }

}
