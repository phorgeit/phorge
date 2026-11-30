<?php

final class PHUICurtainObjectRefView
  extends AphrontTagView {

  private $handle;
  private $epoch;
  private $highlighted;
  private $exiled;
  private $hovercarded = true;
  private $exileNote = false;

  public function setHandle(PhabricatorObjectHandle $handle) {
    $this->handle = $handle;
    return $this;
  }

  public function setEpoch($epoch) {
    $this->epoch = $epoch;
    return $this;
  }

  public function setHighlighted($highlighted) {
    $this->highlighted = $highlighted;
    return $this;
  }

  public function setExiled($is_exiled, $note = false) {
    $this->exiled = $is_exiled;
    $this->exileNote = $note;
    return $this;
  }

  public function setHovercarded($hovercarded) {
    $this->hovercarded = $hovercarded;
    return $this;
  }

  protected function getTagAttributes() {
    $classes = array();
    $classes[] = 'phui-curtain-object-ref-view';

    if ($this->highlighted) {
      $classes[] = 'phui-curtain-object-ref-view-highlighted';
    }

    if ($this->exiled) {
      $classes[] = 'phui-curtain-object-ref-view-exiled';
    }

    $classes = implode(' ', $classes);

    return array(
      'class' => $classes,
    );
  }

  protected function getTagContent() {
    require_celerity_resource('phui-curtain-object-ref-view-css');

    $viewer = $this->getViewer();

    $title_view = $this->newTitle();
    $title_cell = phutil_tag(
      'div',
      array(
        'class' => 'phui-curtain-object-ref-view-title-cell',
      ),
      $title_view);

    $epoch = $this->epoch;
    $epoch_cell = null;
    if ($epoch !== null) {
      $epoch_view = phabricator_dual_datetime($epoch, $viewer);
      $epoch_cell = phutil_tag(
        'div',
        array(
          'class' => 'phui-curtain-object-ref-view-epoch-cell',
        ),
        $epoch_view);
    }

    $exiled_cell = null;
    if ($this->exiled) {
      if ($this->exileNote !== false) {
        $exile_note = $this->exileNote;
      } else {
        $exile_note = pht('No View Permission');
      }

      $exiled_view = array(
        id(new PHUIIconView())->setIcon('fa-eye-slash red'),
        ' ',
        $exile_note,
      );
      $exiled_cell = phutil_tag(
        'div',
        array(
          'class' => 'phui-curtain-object-ref-view-exiled-cell',
        ),
        $exiled_view);
    }

    if (!$epoch_cell && !$exiled_cell) {
      $upper_row_class = 'phui-curtain-object-ref-view-without-content';
    } else {
      $upper_row_class = 'phui-curtain-object-ref-view-with-content';
    }

    $image_view = $this->newImage();
    $image_cell = phutil_tag(
      'div',
      array(
        'class' => 'phui-curtain-object-ref-view-image-cell'.' '.
          $upper_row_class,
      ),
      $image_view);

    $text_cell = phutil_tag(
      'div',
      array(
        'class' => 'phui-curtain-object-ref-view-content-cell'.' '.
          $upper_row_class,
      ),
      array(
        $title_cell,
        $epoch_cell,
        $exiled_cell,
      ));

    return array(
      $image_cell,
      $text_cell,
    );

  }

  private function newTitle() {
    $title_view = null;
    $handle = $this->handle;

    if ($handle) {
      if ($this->hovercarded) {
        $title_view = $handle->renderHovercardLink();
      } else {
        $title_view = $handle->renderLink();
      }
    }

    return $title_view;
  }

  private function newImage() {
    $image_uri = $this->getImageURI();
    $target_uri = $this->getTargetURI();

    $icon_view = null;
    if ($image_uri == null) {
      $icon_view = $this->newIconView();
    }

    if ($image_uri !== null) {
      $image_view = javelin_tag(
        'a',
        array(
          'style' => sprintf('background-image: url(%s)', $image_uri),
          'href' => $target_uri,
          'aural' => false,
        ));
    } else if ($icon_view !== null) {
      $image_view = javelin_tag(
        'a',
        array(
          'href' => $target_uri,
          'class' => 'phui-curtain-object-ref-view-icon-image',
          'aural' => false,
        ),
        $icon_view);
    } else {
      $image_view = null;
    }

    return $image_view;
  }

  private function getTargetURI() {
    $target_uri = null;
    $handle = $this->handle;

    if ($handle) {
      $target_uri = $handle->getURI();
    }

    return $target_uri;
  }

  private function getImageURI() {
    $image_uri = null;
    $handle = $this->handle;

    if ($handle) {
      $image_uri = $handle->getImageURI();
    }

    return $image_uri;
  }

  private function newIconView() {
    $icon_view = null;
    $handle = $this->handle;

    if ($handle) {
      $icon_view = id(new PHUIIconView())
        ->setIcon($handle->getIcon());
    }

    return $icon_view;
  }


}
