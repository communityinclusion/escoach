<?php

declare(strict_types=1);

namespace Drupal\Tests\menu_breadcrumb\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\DataProvider;
use Drupal\Core\Routing\RouteMatch;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\node\Traits\ContentTypeCreationTrait;
use Drupal\Tests\node\Traits\NodeCreationTrait;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Symfony\Component\Routing\Route;

/**
 * Tests taxonomy attachment when the term route carries a default parameter.
 *
 * The menu_breadcrumb_test module adds an "mb_test_view" default to
 * entity.taxonomy_term.canonical, as a route enhancer such as Views would.
 * Stored menu tree key may or may not include route defaults based on the
 * route type, so allow both.
 *
 * @coversDefaultClass \Drupal\menu_breadcrumb\MenuBasedBreadcrumbBuilder
 * @group menu_breadcrumb
 */
#[Group('menu_breadcrumb')]
#[RunTestsInSeparateProcesses]
class MenuBasedBreadcrumbBuilderRouteDefaultsTest extends KernelTestBase {

  use ContentTypeCreationTrait;
  use NodeCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'field',
    'filter',
    'link',
    'menu_breadcrumb',
    'menu_breadcrumb_test',
    'menu_link_content',
    'node',
    'system',
    'taxonomy',
    'text',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('menu_link_content');
    $this->installEntitySchema('taxonomy_term');
    $this->installSchema('node', ['node_access']);
    // Installs system.menu.main.
    $this->installConfig(['field', 'filter', 'node', 'system', 'menu_breadcrumb']);

    $this->createContentType(['type' => 'page', 'name' => 'Page']);

    FieldStorageConfig::create([
      'field_name' => 'field_category',
      'type' => 'entity_reference',
      'entity_type' => 'node',
      'settings' => ['target_type' => 'taxonomy_term'],
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_category',
      'entity_type' => 'node',
      'bundle' => 'page',
      'label' => 'Category',
      'settings' => ['handler' => 'default'],
    ])->save();

    $menus = $this->config('menu_breadcrumb.settings')->get('menu_breadcrumb_menus');
    $menus['main']['taxattach'] = 1;
    $this->config('menu_breadcrumb.settings')
      ->set('menu_breadcrumb_menus', $menus)
      ->set('append_member_page', TRUE)
      ->save();
  }

  /**
   * The term menu link URI forms to test against.
   *
   * @return array
   *   Each case is the link URI prefix (the term ID is appended in the test):
   *   - internal: route matching bakes the route default into the stored key.
   *   - entity: only the explicit "taxonomy_term" parameter is stored.
   */
  public static function linkUriProvider(): array {
    return [
      'path form' => ['internal:/taxonomy/term/'],
      'entity form' => ['entity:taxonomy_term/'],
    ];
  }

  /**
   * Tests applies()/build() find the attachment regardless of link URI form.
   *
   * @param string $link_uri_prefix
   *   The menu link URI, minus the term ID.
   *
   * @dataProvider linkUriProvider
   *
   * @covers ::applies
   * @covers ::build
   */
  #[DataProvider('linkUriProvider')]
  public function testTaxonomyAttachmentWithRouteDefaultParameter(string $link_uri_prefix): void {
    $route = $this->container->get('router.route_provider')
      ->getRouteByName('entity.taxonomy_term.canonical');
    $this->assertSame('test_view', $route->getDefault('mb_test_view'));

    Vocabulary::create(['vid' => 'tags', 'name' => 'Tags'])->save();
    $term = Term::create(['vid' => 'tags', 'name' => 'Category term']);
    $term->save();

    MenuLinkContent::create([
      'title' => 'Category term',
      'menu_name' => 'main',
      'link' => ['uri' => $link_uri_prefix . $term->id()],
    ])->save();

    $node = $this->createNode([
      'title' => 'Attached node',
      'type' => 'page',
      'field_category' => $term->id(),
    ]);

    $node_route = new Route('/node/{node}', ['_title' => 'Attached node'], [], [
      'parameters' => ['node' => ['type' => 'entity:node']],
    ]);
    $route_match = new RouteMatch(
      'test.attached_node',
      $node_route,
      ['node' => $node],
      ['node' => (string) $node->id()],
    );

    $builder = $this->container->get('menu_breadcrumb.breadcrumb.default');

    $this->assertTrue($builder->applies($route_match));
    $this->assertSame('main', $builder->getMenuName());
    $this->assertSame($node->id(), $builder->getTaxonomyAttachment()->id());

    $links = $builder->build($route_match)->getLinks();
    $this->assertSame('Category term', (string) $links[0]->getText());
    $this->assertSame($term->toUrl()->toString(), $links[0]->getUrl()->toString());

    $last = end($links);
    $this->assertSame('Attached node', (string) $last->getText());
    $this->assertSame('<none>', $last->getUrl()->getRouteName());
  }

}
