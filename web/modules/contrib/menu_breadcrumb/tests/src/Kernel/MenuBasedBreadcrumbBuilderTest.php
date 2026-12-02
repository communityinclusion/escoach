<?php

declare(strict_types=1);

namespace Drupal\Tests\menu_breadcrumb\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Controller\TitleResolverInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Menu\MenuActiveTrailInterface;
use Drupal\Core\Menu\MenuLinkManagerInterface;
use Drupal\Core\Routing\AdminContext;
use Drupal\Core\Routing\RouteMatch;
use Drupal\KernelTests\KernelTestBase;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\menu_breadcrumb\MenuBasedBreadcrumbBuilder;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\Tests\node\Traits\ContentTypeCreationTrait;
use Drupal\Tests\node\Traits\NodeCreationTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Route;

/**
 * Kernel coverage for menu based breadcrumb builder.
 *
 * @coversDefaultClass \Drupal\menu_breadcrumb\MenuBasedBreadcrumbBuilder
 * @group menu_breadcrumb
 */
#[Group('menu_breadcrumb')]
#[RunTestsInSeparateProcesses]
class MenuBasedBreadcrumbBuilderTest extends KernelTestBase {

  use ContentTypeCreationTrait;
  use NodeCreationTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'field',
    'filter',
    'link',
    'menu_breadcrumb',
    'menu_link_content',
    'node',
    'system',
    'taxonomy',
    'text',
    'user',
  ];

  /**
   * Route for the node canonical link.
   *
   * @var \Symfony\Component\Routing\Route
   */
  protected Route $nodeRoute;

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

    // Use "derived" active trail supplied to route match passed to applies().
    $this->config('menu_breadcrumb.settings')
      ->set('derived_active_trail', TRUE)
      ->save();

    $this->nodeRoute = $this->container->get('router.route_provider')
      ->getRouteByName('entity.node.canonical');
  }

  /**
   * Test applies() when current route is on a selected menu.
   *
   * @covers ::applies
   */
  public function testAppliesWithMenuTrail(): void {
    [$node] = $this->createNodeWithMenuLink('Only page');

    $builder = $this->getBuilder();
    $this->assertTrue($builder->applies($this->nodeRouteMatch($node)));

    // The matched menu is stashed on the builder for build().
    $this->assertSame('main', $builder->getMenuName());
  }

  /**
   * Test applies() when route is not on a selected menu.
   *
   * @covers ::applies
   */
  public function testDoesNotApplyWithoutMenuTrail(): void {
    $node = $this->createNode(['title' => 'Unlinked', 'type' => 'page']);

    $this->assertFalse($this->getBuilder()->applies($this->nodeRouteMatch($node)));
  }

  /**
   * Test applies() on admin routes when disable_admin_page is set.
   *
   * @covers ::applies
   */
  public function testDoesNotApplyOnAdminRoute(): void {
    [$node] = $this->createNodeWithMenuLink('Admin-ish page');

    $admin_route = clone $this->nodeRoute;
    $admin_route->setOption('_admin_route', TRUE);
    $route_match = new RouteMatch(
      'entity.node.canonical',
      $admin_route,
      ['node' => $node],
      ['node' => (string) $node->id()],
    );

    $this->assertFalse($this->getBuilder()->applies($route_match));
  }

  /**
   * Tests applies() when determine_menu is false.
   *
   * @covers ::applies
   */
  public function testDoesNotApplyWhenDetermineMenuDisabled(): void {
    [$node] = $this->createNodeWithMenuLink('Some page');

    $this->config('menu_breadcrumb.settings')->set('determine_menu', FALSE)->save();

    $this->assertFalse($this->getBuilder()->applies($this->nodeRouteMatch($node)));
  }

  /**
   * Tests build() returns the menu trail, root first, current page last.
   *
   * @covers ::applies
   * @covers ::build
   */
  public function testBuildFollowsMenuHierarchy(): void {
    [$a, $a_plugin] = $this->createNodeWithMenuLink('Level A');
    [$b, $b_plugin] = $this->createNodeWithMenuLink('Level B', $a_plugin);
    [$c] = $this->createNodeWithMenuLink('Level C', $b_plugin);

    $builder = $this->getBuilder();
    $route_match = $this->nodeRouteMatch($c);
    $this->assertTrue($builder->applies($route_match));

    $breadcrumb = $builder->build($route_match);
    $links = $breadcrumb->getLinks();

    $this->assertCount(3, $links);

    $this->assertSame('Level A', (string) $links[0]->getText());
    $this->assertSame($a->toUrl()->toString(), $links[0]->getUrl()->toString());

    $this->assertSame('Level B', (string) $links[1]->getText());
    $this->assertSame($b->toUrl()->toString(), $links[1]->getUrl()->toString());

    // Default: append_current_page on.
    $this->assertSame('Level C', (string) $links[2]->getText());
    // Default: current_page_as_link off.
    $this->assertSame('<none>', $links[2]->getUrl()->getRouteName());

    // Cache metadata the builder promises.
    $this->assertContains('route', $breadcrumb->getCacheContexts());
    $this->assertContains('url.path', $breadcrumb->getCacheContexts());
    $this->assertContains('route.menu_active_trails:main', $breadcrumb->getCacheContexts());
  }

  /**
   * Tests current_page_as_link option keeps final breadcrumb linked.
   *
   * @covers ::build
   */
  public function testCurrentPageAsLink(): void {
    [, $a_plugin] = $this->createNodeWithMenuLink('Parent');
    [$c] = $this->createNodeWithMenuLink('Child', $a_plugin);

    $this->config('menu_breadcrumb.settings')->set('current_page_as_link', TRUE)->save();

    $builder = $this->getBuilder();
    $route_match = $this->nodeRouteMatch($c);
    $builder->applies($route_match);
    $links = $builder->build($route_match)->getLinks();

    $this->assertCount(2, $links);
    $this->assertSame('Child', (string) $links[1]->getText());
    $this->assertSame($c->toUrl()->toString(), $links[1]->getUrl()->toString());
  }

  /**
   * Tests add_home option prepends a Home entry.
   *
   * @covers ::build
   */
  public function testBuildAddsHomeLink(): void {
    [, $a_plugin] = $this->createNodeWithMenuLink('Parent');
    [$c] = $this->createNodeWithMenuLink('Child', $a_plugin);

    $this->config('menu_breadcrumb.settings')->set('add_home', TRUE)->save();

    $builder = $this->getBuilder();
    $route_match = $this->nodeRouteMatch($c);
    $builder->applies($route_match);
    $links = $builder->build($route_match)->getLinks();

    $this->assertCount(3, $links);
    $this->assertSame('Home', (string) $links[0]->getText());
    $this->assertSame('/', $links[0]->getUrl()->toString());
  }

  /**
   * Tests applies()/build() for node "attached" to menu by term reference.
   *
   * @covers ::applies
   * @covers ::build
   */
  public function testTaxonomyAttachment(): void {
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

    // Enable taxonomy attachment for 'main' menu, append member page as
    // final (unlinked) breadcrumb.
    $menus = $this->config('menu_breadcrumb.settings')->get('menu_breadcrumb_menus');
    $menus['main']['taxattach'] = 1;
    $this->config('menu_breadcrumb.settings')
      ->set('menu_breadcrumb_menus', $menus)
      ->set('append_member_page', TRUE)
      ->save();

    Vocabulary::create(['vid' => 'tags', 'name' => 'Tags'])->save();
    $term = Term::create(['vid' => 'tags', 'name' => 'Category term']);
    $term->save();
    MenuLinkContent::create([
      'title' => 'Category term',
      'menu_name' => 'main',
      'link' => ['uri' => 'entity:taxonomy_term/' . $term->id()],
    ])->save();

    // The node itself has no menu link, only the term reference.
    $node = $this->createNode([
      'title' => 'Attached node',
      'type' => 'page',
      'field_category' => $term->id(),
    ]);

    // Route with static title, so build()'s "add missing current page" path
    // can resolve without node title callback.
    $route = new Route('/node/{node}', ['_title' => 'Attached node'], [], [
      'parameters' => ['node' => ['type' => 'entity:node']],
    ]);
    $route_match = new RouteMatch(
      'test.attached_node',
      $route,
      ['node' => $node],
      ['node' => (string) $node->id()],
    );

    $builder = $this->getBuilder();
    $this->assertTrue($builder->applies($route_match));
    $this->assertSame($node->id(), $builder->getTaxonomyAttachment()->id());

    $links = $builder->build($route_match)->getLinks();

    $this->assertSame('Category term', (string) $links[0]->getText());
    $this->assertSame($term->toUrl()->toString(), $links[0]->getUrl()->toString());

    $last = end($links);
    $this->assertSame('Attached node', (string) $last->getText());
    $this->assertSame('<none>', $last->getUrl()->getRouteName());
  }

  /**
   * Tests the current page is not duplicated when route parameters reorder.
   *
   * @covers ::build
   * @see https://www.drupal.org/project/menu_breadcrumb/issues/3505550
   */
  public function testCurrentPageNotDuplicatedWhenParametersReordered(): void {
    MenuLinkContent::create([
      'title' => 'Two param page',
      'menu_name' => 'main',
      'link' => ['uri' => 'route:test.two_params;one=1&two=2'],
    ])->save();

    // The route match carries the same parameters in a different order, as a
    // route enhancer may return them.
    $route = new Route('/p/{one}/{two}', ['_title' => 'Two param page']);
    $route_match = new RouteMatch(
      'test.two_params',
      $route,
      ['two' => '2', 'one' => '1'],
      ['two' => '2', 'one' => '1'],
    );

    $builder = $this->getBuilder();
    $this->assertTrue($builder->applies($route_match));

    // A strict comparison would treat the reordered parameters as a different
    // page and append 'Two param page' a second time.
    $links = $builder->build($route_match)->getLinks();
    $this->assertCount(1, $links);
    $this->assertSame('Two param page', (string) $links[0]->getText());
  }

  /**
   * Tests a subclass built against the released 2.0.1 constructor.
   *
   * Params $route_provider and $path_matcher were added to
   * MenuBasedBreadcrumbBuilder::__construct().
   *
   * Subclasses built before that point should still function with optional
   * parameters. Test creating MenuBasedBreadcrumbBuilder using 10 params.
   *
   * @covers ::__construct
   * @see https://www.drupal.org/project/menu_breadcrumb/issues/3537300
   */
  public function testReleasedConstructorSignatureRemainsUsable(): void {
    $legacy = new class(
      $this->container->get('config.factory'),
      $this->container->get('menu.active_trail'),
      $this->container->get('plugin.manager.menu.link'),
      $this->container->get('router.admin_context'),
      $this->container->get('title_resolver'),
      $this->container->get('request_stack'),
      $this->container->get('language_manager'),
      $this->container->get('entity_type.manager'),
      $this->container->get('cache.menu'),
      $this->container->get('lock'),
    ) extends MenuBasedBreadcrumbBuilder {

      // phpcs:ignore Generic.CodeAnalysis.UselessOverridingMethod.Found
      public function __construct(
        ConfigFactoryInterface $config_factory,
        MenuActiveTrailInterface $menu_active_trail,
        MenuLinkManagerInterface $menu_link_manager,
        AdminContext $admin_context,
        TitleResolverInterface $title_resolver,
        RequestStack $request_stack,
        LanguageManagerInterface $language_manager,
        EntityTypeManagerInterface $entity_type_manager,
        CacheBackendInterface $cache_menu,
        LockBackendInterface $lock,
      ) {
        parent::__construct(
          $config_factory,
          $menu_active_trail,
          $menu_link_manager,
          $admin_context,
          $title_resolver,
          $request_stack,
          $language_manager,
          $entity_type_manager,
          $cache_menu,
          $lock,
        );
      }

    };

    [$node] = $this->createNodeWithMenuLink('Legacy subclass page');
    $route_match = $this->nodeRouteMatch($node);

    $this->assertTrue($legacy->applies($route_match));
    $this->assertCount(1, $legacy->build($route_match)->getLinks());
  }

  /**
   * A trail item with its link deleted must not raise an exception.
   *
   * @covers ::build
   * @see https://www.drupal.org/project/menu_breadcrumb/issues/3619434
   */
  public function testStaleMenuLinkInTrailIsSkipped(): void {
    [, $parent_plugin] = $this->createNodeWithMenuLink('Parent');
    [$child, , $child_link] = $this->createNodeWithMenuLink('Child', $parent_plugin);

    $route = new Route('/node/{node}', ['_title' => 'Child'], [], [
      'parameters' => ['node' => ['type' => 'entity:node']],
    ]);
    $route_match = new RouteMatch('entity.node.canonical', $route, ['node' => $child], ['node' => (string) $child->id()]);

    $builder = $this->getBuilder();
    $this->assertTrue($builder->applies($route_match));

    // Child link is deleted, resolved trail still names it.
    $child_link->delete();

    // Without hasDefinition() guard, createInstance() throws
    // PluginNotFoundException here.
    $links = $builder->build($route_match)->getLinks();
    $this->assertSame('Parent', (string) $links[0]->getText());
  }

  /**
   * A trail with every link deleted must not raise an exception.
   *
   * @covers ::build
   * @see https://www.drupal.org/project/menu_breadcrumb/issues/3619434
   */
  public function testFullyStaleTrailYieldsEmptyBreadcrumb(): void {
    [, $parent_plugin, $parent_link] = $this->createNodeWithMenuLink('Parent');
    [$child, , $child_link] = $this->createNodeWithMenuLink('Child', $parent_plugin);

    // A route with no title, so no current-page link is invented either.
    $route = new Route('/node/{node}', [], [], [
      'parameters' => ['node' => ['type' => 'entity:node']],
    ]);
    $route_match = new RouteMatch('entity.node.canonical', $route, ['node' => $child], ['node' => (string) $child->id()]);

    $builder = $this->getBuilder();
    $this->assertTrue($builder->applies($route_match));

    $child_link->delete();
    $parent_link->delete();

    $this->assertSame([], $builder->build($route_match)->getLinks());
  }

  /**
   * Returns a fresh breadcrumb builder.
   *
   * Builder reads config in constructor, tests changing config must fetch
   * after config has been re-read.
   *
   * @return \Drupal\menu_breadcrumb\MenuBasedBreadcrumbBuilder
   *   The builder service.
   */
  protected function getBuilder() {
    return $this->container->get('menu_breadcrumb.breadcrumb.default');
  }

  /**
   * Creates node and matching menu link in 'main' menu.
   *
   * @param string $title
   *   Title for node and menu link.
   * @param string|null $parent
   *   Optional parent menu link plugin ID.
   *
   * @return array
   *   Tuple of [node, menu link plugin ID, menu link entity].
   */
  protected function createNodeWithMenuLink(string $title, ?string $parent = NULL): array {
    $node = $this->createNode(['title' => $title, 'type' => 'page']);
    $values = [
      'title' => $title,
      'menu_name' => 'main',
      'link' => ['uri' => 'entity:node/' . $node->id()],
    ];
    if ($parent !== NULL) {
      $values['parent'] = $parent;
    }
    $link = MenuLinkContent::create($values);
    $link->save();
    return [$node, $link->getPluginId(), $link];
  }

  /**
   * Builds route match for a node's canonical route.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node.
   *
   * @return \Drupal\Core\Routing\RouteMatch
   *   The route match.
   */
  protected function nodeRouteMatch(NodeInterface $node): RouteMatch {
    return new RouteMatch(
      'entity.node.canonical',
      $this->nodeRoute,
      ['node' => $node],
      ['node' => (string) $node->id()],
    );
  }

}
