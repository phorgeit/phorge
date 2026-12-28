<?php

final class HeraldTranscriptListController extends HeraldController {

  protected function buildApplicationCrumbs() {
    $crumbs = parent::buildApplicationCrumbs();

    $crumbs->addTextCrumb(
      pht('Transcripts'),
      $this->getApplicationURI('transcript/'));
    return $crumbs;
  }

  public function handleRequest(AphrontRequest $request) {
    return id(new HeraldTranscriptSearchEngine())
      ->setController($this)
      ->buildResponse();
  }

}
