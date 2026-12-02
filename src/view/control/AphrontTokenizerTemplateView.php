<?php

final class AphrontTokenizerTemplateView extends AphrontView {

  private $value;
  private $name;
  private $id;
  private $browseURI;
  private $initialValue;

  /**
   * @param string $browse_uri /typeahead/browse/* URI of a datasource
   */
  public function setBrowseURI($browse_uri) {
    $this->browseURI = $browse_uri;
    return $this;
  }

  /**
   * @param string $id HTML id of the tokenizer div container
   */
  public function setID($id) {
    $this->id = $id;
    return $this;
  }

  /**
   * @param array<PhabricatorTypeaheadTokenView> $value
   */
  public function setValue(array $value) {
    assert_instances_of($value, PhabricatorTypeaheadTokenView::class);
    $this->value = $value;
    return $this;
  }

  public function getValue() {
    return $this->value;
  }

  /**
   * @param string $name Field name
   */
  public function setName($name) {
    $this->name = $name;
    return $this;
  }

  public function getName() {
    return $this->name;
  }

  public function setInitialValue(array $initial_value) {
    $this->initialValue = $initial_value;
    return $this;
  }

  public function getInitialValue() {
    return $this->initialValue;
  }

  /**
   * @return PhutilSafeHTML
   */
  public function render() {
    require_celerity_resource('aphront-tokenizer-control-css');

    $id = $this->id;
    $name = $this->getName();
    $tokens = nonempty($this->getValue(), array());

    $input = javelin_tag(
      'input',
      array(
        'mustcapture' => true,
        'name'        => $name,
        'class'       => 'jx-tokenizer-input',
        'sigil'       => 'tokenizer-input',
        'style'       => 'width: 0px;',
        'disabled'    => 'disabled',
        'type'        => 'text',
      ));

    $content = $tokens;
    $content[] = $input;
    $content[] = phutil_tag('div', array('style' => 'clear: both;'), '');

    $container_attributes = array(
      'class' => 'jx-tokenizer-container',
      'sigil' => 'tokenizer-container',
    );

    if ($id !== null) {
      $container_attributes['id'] = $id;
    }

    $container = javelin_tag('div', $container_attributes, $content);

    $browse = id(new PHUIButtonView())
      ->setTag('a')
      ->setIcon('fa-search')
      ->addClass('tokenizer-browse-button')
      ->setAuralLabel('Browse')
      ->setColor(PHUIButtonView::GREY)
      ->addSigil('tokenizer-browse');

    $classes = array();
    $classes[] = 'jx-tokenizer-frame';

    if ($this->browseURI) {
      $classes[] = 'has-browse';
    }

    $initial = array();
    $initial_value = $this->getInitialValue();
    if ($initial_value) {
      foreach ($this->getInitialValue() as $value) {
        $initial[] = phutil_tag(
          'input',
          array(
            'type' => 'hidden',
            'name' => $name.'.initial[]',
            'value' => $value,
          ));
      }
    }

    $frame = javelin_tag(
      'div',
      array(
        'class' => implode(' ', $classes),
        'sigil' => 'tokenizer-frame',
      ),
      array(
        $container,
        $browse,
        $initial,
      ));

    return $frame;
  }

}
