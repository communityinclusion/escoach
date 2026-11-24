<?php

namespace Drupal\Tests\page_manager\FunctionalJavascript;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\block_content\Entity\BlockContent;
use Drupal\block_content\Entity\BlockContentType;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\FunctionalJavascriptTests\WebDriverTestBase;
use Drupal\Tests\contextual\FunctionalJavascript\ContextualLinkClickTrait;
use Drupal\Tests\page_manager\Traits\WebDriverFormSubmitTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;

/**
 * Tests the contextual links the placed blocks.
 *
 * @group page_manager
 */
#[Group('page_manager')]
#[RunTestsInSeparateProcesses]
class PageBlockDisplayVariantContextualLinksTest extends WebDriverTestBase {

  use WebDriverFormSubmitTrait;
  use ContextualLinkClickTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'starterkit_theme';

  /**
   * Testing content block.
   *
   * @var \Drupal\block_content\BlockContentInterface
   */
  protected $contentBlock;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'block_content',
    'contextual',
    'views_ui',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    BlockContentType::create(['id' => 'test_block_type', 'label' => 'test_block_type'])->save();
    // Create a text_long field for the block body.
    FieldStorageConfig::create([
      'field_name' => 'field_test_body',
      'entity_type' => 'block_content',
      'type' => 'text_long',
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_test_body',
      'entity_type' => 'block_content',
      'bundle' => 'test_block_type',
      'label' => 'Body',
    ])->save();

    $display_repository = $this->container->get('entity_display.repository');
    $display_repository->getFormDisplay('block_content', 'test_block_type')
      ->setComponent('field_test_body', ['type' => 'text_textarea'])
      ->save();
    $display_repository->getViewDisplay('block_content', 'test_block_type')
      ->setComponent('field_test_body', [
        'label' => 'hidden',
        'type' => 'text_default',
      ])
      ->save();
    $this->contentBlock = BlockContent::create([
      'type' => 'test_block_type',
      'uuid' => '86ed355c-2ce2-4835-8e6e-baeb8227d724',
      'info' => 'Test block content',
      'field_test_body' => 'Test block content body',
    ]);
    $this->contentBlock->save();

    // Install the test module after you create the content block.
    \Drupal::service('module_installer')
      ->install(['page_manager_contextual_links_test']);

    $administer_block_content = version_compare(\Drupal::VERSION, '10.0', '>') ? 'administer block content' : 'administer views';

    $this->drupalLogin($this->createUser([
      'access contextual links',
      'access user profiles',
      'administer blocks',
      'administer views',
      $administer_block_content,
    ]));
  }

  /**
   * Tests the contextual links the placed blocks.
   */
  public function testContextualLinks() {
    $this->drupalGet('page-manager-test/page-block-display-variant');
    $assert_session = $this->assertSession();
    $session = $this->getSession();

    // Make sure that the page titles and content are correct.
    $assert_session->pageTextContains('Test custom block');
    $assert_session->pageTextContains('Test block content body');
    $assert_session->pageTextContains("Who's online");
    $assert_session->pageTextContains("There are currently 1 users online.");
    $page_url = $session->getCurrentUrl();

    // Make sure that you can edit the block with the contextual link.
    $this->clickContextualLink('.block-block-content', 'Edit');
    $assert_session->fieldValueEquals('Block description', 'Test block content');
    $assert_session->fieldValueEquals('Body', 'Test block content body');

    // Make sure that the contextual link destination is correct.
    $session->getPage()->pressButton('Save');
    $this->waitForPage();
    $assert_session->pageTextContains('Test block content has been updated.');
    $this->assertEquals($page_url, $session->getCurrentUrl());

    // Make sure that you can edit the view with the contextual link.
    $this->clickContextualLink('.block-views', 'Edit view');

    // Make sure that the contextual link destination is correct.
    $session->getPage()->pressButton('Save');
    $this->waitForPage();
    $assert_session->pageTextContains("The view Who's online block has been saved.");
    $this->assertEquals($page_url, $session->getCurrentUrl());
  }

}
