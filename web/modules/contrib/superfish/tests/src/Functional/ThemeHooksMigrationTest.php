<?php

namespace Drupal\Tests\superfish\Functional;

use Drupal\Component\Utility\Html;
use Drupal\Core\Menu\MenuTreeParameters;
use Drupal\Core\Template\Attribute;
use Drupal\Core\Url;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\superfish\Hook\ThemeHooks;
use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that the Superfish theme hooks and preprocessors are wired correctly.
 *
 * Covers the preprocessors moved from superfish.theme.inc into the ThemeHooks
 * class and registered as "initial preprocess" callbacks, as well as the
 * legacy template_preprocess_superfish*() delegates.
 *
 * @group superfish
 */
#[Group('superfish')]
#[RunTestsInSeparateProcesses]
class ThemeHooksMigrationTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'block',
    'menu_link_content',
    'superfish',
  ];

  /**
   * The name of the menu used in the test.
   */
  protected string $menuName = 'tools';

  /**
   * Tests that a rendered Superfish menu contains the preprocessed markup.
   */
  public function testRenderedMenuMarkup(): void {
    $this->drupalPlaceBlock('superfish:' . $this->menuName, [
      'expand_all_items' => TRUE,
      'depth' => 0,
    ]);

    $parent = $this->createMenuLink('Parent link');
    $this->createMenuLink('Child one', TRUE, $parent->getPluginId());
    $this->createMenuLink('Top level link');

    $this->drupalGet('<front>');

    // The menu wrapper from superfish.html.twig, prepared by
    // ThemeHooks::preprocessSuperfish().
    $this->assertSession()->elementExists('xpath', '//nav/ul[contains(@class, "sf-menu") and contains(@class, "sf-style-default")]');
    $this->assertSession()->elementExists('xpath', '//nav[@aria-label="Tools"]');

    // Item classes prepared by ThemeHooks::preprocessSuperfishMenuItems().
    $this->assertSession()->elementExists('xpath', '//li[contains(@class, "sf-first") and contains(@class, "sf-last")]');
    $this->assertSession()->elementExists('xpath', '//li[contains(@class, "sf-depth-1")]');

    // A parent item gets the "menuparent" link variant with ARIA attributes.
    $this->assertSession()->elementExists('xpath', '//a[contains(@class, "menuparent") and @aria-haspopup="menu"]');

    // The front page link gets the "is-active" and "active-trail" classes.
    $this->assertSession()->elementExists('xpath', '//a[contains(@class, "is-active")]');
    $this->assertSession()->elementExists('xpath', '//li[contains(@class, "active-trail")]');

    // The sub-menu is rendered recursively through the same theme hook:
    // ThemeHooks::preprocessSuperfishMenuItems() runs for the nested
    // "superfish_menu_items" render array as well.
    $this->assertSession()->linkExists('Child one');
    $this->assertSession()->elementExists('xpath', '//li[contains(@class, "sf-depth-2")]');
  }

  /**
   * Tests the legacy preprocess delegates in superfish.theme.inc.
   */
  public function testLegacyPreprocessDelegates(): void {
    // Simulate the D10 registry behaviour: the include file is loaded through
    // the "file" key, then the legacy functions are invoked directly.
    $this->assertTrue(
      (bool) \Drupal::moduleHandler()->loadInclude('superfish', 'inc', 'superfish.theme'),
      'superfish.theme.inc could be loaded.'
    );
    $this->assertTrue(function_exists('template_preprocess_superfish'));
    $this->assertTrue(function_exists('template_preprocess_superfish_menu_items'));

    // The delegates must produce the same result as the class methods.
    $element = [
      '#menu_name' => $this->menuName,
      '#html_id' => 'superfish-tools-test',
      '#settings' => [
        'menu_type' => 'navbar',
        'style' => 'none',
        'ulclass' => 'my-menu-class',
      ],
      '#tree' => [],
    ];

    $legacy_variables = ['element' => $element];
    template_preprocess_superfish($legacy_variables);

    $class_variables = ['element' => $element];
    \Drupal::service(ThemeHooks::class)->preprocessSuperfish($class_variables);

    $this->assertSame('superfish-tools-test', $legacy_variables['id']);
    $this->assertStringContainsString('sf-menu', $legacy_variables['menu_classes']);
    $this->assertStringContainsString('my-menu-class', $legacy_variables['menu_classes']);
    $this->assertSame($class_variables, $legacy_variables);

    // Build a real menu tree for the menu items preprocessor. The same
    // manipulators as in SuperfishBlock::build() are applied, so that the
    // tree elements carry access results. A leaf item is added so that the
    // "sf-no-children"/"sf-last" branches are covered as well.
    $parent = $this->createMenuLink('Parent link');
    $this->createMenuLink('Child one', TRUE, $parent->getPluginId());
    $this->createMenuLink('Top level link');

    $menu_tree = \Drupal::menuTree();
    $tree = $menu_tree->load($this->menuName, new MenuTreeParameters());
    $tree = $menu_tree->transform($tree, [
      ['callable' => 'menu.default_tree_manipulators:checkAccess'],
      ['callable' => 'menu.default_tree_manipulators:generateIndexAndSort'],
    ]);

    $menu_settings = [
      'expanded' => TRUE,
      'expand_all_items' => TRUE,
      'itemdepth' => TRUE,
      'liclass' => '',
      'hlclass' => '',
      'add_linkdescription' => FALSE,
      'hide_linkdescription' => FALSE,
      'multicolumn' => FALSE,
      'multicolumn_depth' => 1,
      'multicolumn_levels' => 1,
      'clone_parent' => FALSE,
      'link_text_prefix' => '',
      'link_text_suffix' => '',
    ];

    $legacy_variables = [
      'element' => [
        '#menu_name' => $this->menuName,
        '#tree' => $tree,
        '#settings' => $menu_settings,
        '#cloned_parent' => FALSE,
      ],
    ];
    // The preprocessor generates unique HTML ids; reset the registry so both
    // runs produce identical values.
    Html::resetSeenIds();
    template_preprocess_superfish_menu_items($legacy_variables);

    $class_variables = ['element' => $legacy_variables['element']];
    Html::resetSeenIds();
    \Drupal::service(ThemeHooks::class)->preprocessSuperfishMenuItems($class_variables);

    // The delegate must produce the same result as the class method: compare
    // the pure-array and scalar parts, the render arrays contain distinct
    // object instances of FormattableMarkup and Url.
    $this->assertCount(2, $legacy_variables['menu_items']);

    foreach ([0, 1] as $i) {
      $legacy_item = $legacy_variables['menu_items'][$i];
      $class_item = $class_variables['menu_items'][$i];

      $this->assertInstanceOf(Attribute::class, $legacy_item['attributes']);

      // <li> and link classes: covers the is-active, sf-depth-* and
      // sf-external branches.
      $this->assertSame($class_item['attributes']->toArray(), $legacy_item['attributes']->toArray());
      $this->assertSame($class_item['link']['#options'], $legacy_item['link']['#options']);
      $this->assertSame($class_item['link_menuparent']['#options'], $legacy_item['link_menuparent']['#options']);

      // The link titles and URLs.
      $this->assertSame((string) $class_item['link']['#title'], (string) $legacy_item['link']['#title']);
      $this->assertSame($class_item['link']['#url']->toString(), $legacy_item['link']['#url']->toString());
      $this->assertSame((string) $class_item['link_menuparent']['#title'], (string) $legacy_item['link_menuparent']['#title']);

      // The multicolumn flags.
      foreach (['multicolumn_wrapper', 'multicolumn_content', 'multicolumn_column'] as $flag) {
        $this->assertSame($class_item[$flag], $legacy_item[$flag]);
      }

      // The children render array: the #tree key holds Element objects and
      // is compared by size only.
      if (is_array($class_item['children'])) {
        $this->assertSame($class_item['children']['#theme'], $legacy_item['children']['#theme']);
        $this->assertSame($class_item['children']['#menu_name'], $legacy_item['children']['#menu_name']);
        $this->assertSame($class_item['children']['#settings'], $legacy_item['children']['#settings']);
        $this->assertSame($class_item['children']['#cloned_parent'], $legacy_item['children']['#cloned_parent']);
        $this->assertCount(count($class_item['children']['#tree']), $legacy_item['children']['#tree']);
      }
      else {
        $this->assertSame($class_item['children'], $legacy_item['children']);
      }
    }

    // Branch coverage: the first item is a parent (sorted first), the second
    // one is a childless leaf.
    $first_classes = (string) $legacy_variables['menu_items'][0]['attributes']->offsetGet('class');
    $this->assertStringContainsString('sf-first', $first_classes);
    $this->assertStringContainsString('menuparent', $first_classes);
    $this->assertStringContainsString('Parent link', (string) $legacy_variables['menu_items'][0]['link']['#title']);
    $this->assertSame(Url::fromRoute('<front>')->toString(), $legacy_variables['menu_items'][0]['link']['#url']->toString());

    $second_classes = (string) $legacy_variables['menu_items'][1]['attributes']->offsetGet('class');
    $this->assertStringContainsString('sf-no-children', $second_classes);
    $this->assertStringContainsString('sf-last', $second_classes);
    $this->assertStringContainsString('Top level link', (string) $legacy_variables['menu_items'][1]['link']['#title']);
    $this->assertSame('', $legacy_variables['menu_items'][1]['children']);
  }

  /**
   * Creates a menu link in the test menu.
   *
   * @param string $title
   *   The link title.
   * @param bool $enabled
   *   Whether the link is enabled.
   * @param string|null $parent
   *   The plugin ID of the parent link, or NULL for a top-level link.
   *
   * @return \Drupal\menu_link_content\Entity\MenuLinkContent
   *   The created menu link.
   */
  protected function createMenuLink(string $title, bool $enabled = TRUE, ?string $parent = NULL): MenuLinkContent {
    $link = MenuLinkContent::create([
      'title' => $title,
      'link' => [['uri' => 'internal:/']],
      'menu_name' => $this->menuName,
      'enabled' => $enabled,
      'expanded' => TRUE,
    ]);
    if ($parent) {
      $link->set('parent', $parent);
    }
    $link->save();
    return $link;
  }

}
