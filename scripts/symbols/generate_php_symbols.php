#!/usr/bin/env php
<?php

$root = dirname(dirname(dirname(__FILE__)));
require_once $root.'/scripts/__init_script__.php';

$args = new PhutilArgumentParser($argv);
$args->setSynopsis(pht(<<<EOSYNOPSIS
**generate_php_symbols.php** [__options__]

  Generate repository symbols using PHPAST. Paths are read from stdin.
EOSYNOPSIS
  ));
$args->parseStandardArguments();

if (posix_isatty(STDIN)) {
  echo phutil_console_format(
    "%s\n",
    pht(
      'Usage: %s',
      "find . -type f -name '*.php' | ./generate_php_symbols.php"));
  exit(1);
}

$input = file_get_contents('php://stdin');

$parser = PhutilPHPParserLibrary::getParser();

foreach (explode("\n", trim($input)) as $file) {
  if (!phutil_nonempty_string($file)) {
    continue;
  }

  $file = Filesystem::readablePath($file);
  $file_body = Filesystem::readFile($file);

  $ast = $parser->parse($file_body);

  $classlike_finder = new PhpParser\NodeVisitor\FindingVisitor(
    function ($node) {
      return $node instanceof PhpParser\Node\Stmt\ClassLike;
    });
  $function_finder = new PhpParser\NodeVisitor\FindingVisitor(
    function ($node) {
      return $node instanceof PhpParser\Node\Stmt\Function_;
    });
  $const_finder = new PhpParser\NodeVisitor\FindingVisitor(
    function ($node) {
      return $node instanceof PhpParser\Node\Stmt\Const_;
    });

  $namespace_resolver = new PhpParser\NodeVisitor\NameResolver();
  $traverser = new PhpParser\NodeTraverser();
  $traverser->addVisitor($namespace_resolver);
  $traverser->addVisitor($classlike_finder);
  $traverser->addVisitor($function_finder);
  $traverser->addVisitor($const_finder);
  $traverser->traverse($ast);


  /** @var PhpParser\Node\Stmt\Function_ $function */
  foreach ($function_finder->getFoundNodes() as $function) {
    $name = $function->name;
    print_symbol($file, 'function', $name);
  }

  // This also covers interfaces, traits and enums
  /** @var PhpParser\Node\Stmt\ClassLike $class */
  foreach ($classlike_finder->getFoundNodes() as $class) {
    if (!$class->name) {
      continue;
    }
    print_symbol($file, 'class', $class->name);

    foreach ($class->getMethods() as $method) {
      print_symbol($file, 'method', $method->name, $class->name);
    }

    foreach ($class->getProperties() as $member) {
      $prop_item = head($member->props);
      if (!$prop_item) {
        continue;
      }
      if (!$prop_item instanceof PhpParser\Node\PropertyItem) {
        throw new Exception(
          pht('Expected %s, got %s.', 'PropertyItem', get_class($prop_item)));
      }

      print_symbol($file, 'member', $prop_item->name, $class->name);
    }

    foreach ($class->getConstants() as $const_list) {
      foreach ($const_list->consts as $const) {
        print_symbol($file, 'class_const', $const->name, $class->name);
      }
    }
  }

  /** @var PhpParser\Node\Stmt\Const_ $const_list */
  foreach ($const_finder->getFoundNodes() as $const_list) {
    foreach ($const_list->consts as $const) {
      print_symbol($file, 'constant', $const->name);
    }
  }

}

function print_symbol(
  $file,
  $type,
  PhpParser\Node $node,
  ?\PhpParser\Node\Identifier $context = null) {

  $parts = array(
    $context ? $context->name : '',
    $node->name,
    $type,
    'php',
    $node->getStartLine(),
    '/'.ltrim($file, './'),
  );
  echo implode(' ', $parts)."\n";
}
