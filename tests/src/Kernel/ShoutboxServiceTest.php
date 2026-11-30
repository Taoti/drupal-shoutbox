<?php

declare(strict_types=1);

namespace Drupal\Tests\shoutbox\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\shoutbox\Entity\Shout;
use Drupal\shoutbox\Entity\Shoutbox;
use Drupal\shoutbox\ShoutboxService;
use Drupal\Tests\user\Traits\UserCreationTrait;

/**
 * Tests the shoutbox helper service and entity access.
 *
 * @group shoutbox
 */
class ShoutboxServiceTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
    'views',
    'shoutbox',
  ];

  /**
   * The service under test.
   */
  private ShoutboxService $service;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('shoutbox');
    $this->installEntitySchema('shout');
    $this->installConfig(['system']);
    // User 1 bypasses every access check; create it first so the users made
    // in the tests get only the permissions they are given.
    $this->createUser();
    $this->service = $this->container->get('shoutbox.service');
  }

  /**
   * Creates a shout in the given shoutbox.
   */
  private function createShout(Shoutbox $shoutbox, int $created, bool $published = TRUE): Shout {
    $shout = Shout::create([
      'shoutbox' => $shoutbox->id(),
      'shout' => ['value' => 'Message ' . $created, 'format' => 'plain_text'],
      'created' => $created,
      'status' => $published,
    ]);
    $shout->save();
    return $shout;
  }

  /**
   * Tests shout listing: ordering, range, offset and unpublished filtering.
   */
  public function testGetShoutboxShouts(): void {
    $box = Shoutbox::create(['name' => 'Box']);
    $box->save();
    $other = Shoutbox::create(['name' => 'Other']);
    $other->save();

    $this->createShout($box, 100);
    $this->createShout($box, 200);
    $this->createShout($box, 300);
    $this->createShout($box, 400, FALSE);
    $this->createShout($other, 500);

    $shouts = $this->service->getShoutboxShouts($box, 2);
    $this->assertCount(2, $shouts);
    $this->assertSame([300, 200], array_values(array_map(
      static fn (Shout $s): int => $s->getCreatedTime(),
      $shouts
    )));

    $page_two = $this->service->getShoutboxShouts($box, 2, 2);
    $this->assertCount(1, $page_two);
    $this->assertSame(100, reset($page_two)->getCreatedTime());
  }

  /**
   * Tests the shout count, which includes unpublished shouts.
   */
  public function testGetShoutboxNumberOfShouts(): void {
    $box = Shoutbox::create(['name' => 'Box']);
    $box->save();
    $this->createShout($box, 100);
    $this->createShout($box, 200, FALSE);

    $this->assertSame(2, $this->service->getShoutboxNumberOfShouts($box));
  }

  /**
   * Tests that only published shoutboxes are listed, sorted by name.
   */
  public function testGetShoutboxAsArray(): void {
    $b = Shoutbox::create(['name' => 'B box']);
    $b->save();
    $a = Shoutbox::create(['name' => 'A box']);
    $a->save();
    Shoutbox::create(['name' => 'Hidden', 'status' => FALSE])->save();

    $this->assertSame(
      [$a->id() => 'A box', $b->id() => 'B box'],
      $this->service->getShoutboxAsArray()
    );
  }

  /**
   * Tests the shout access handler permissions.
   */
  public function testShoutAccess(): void {
    $box = Shoutbox::create(['name' => 'Box']);
    $box->save();
    $shout = $this->createShout($box, 100);
    $unpublished = $this->createShout($box, 200, FALSE);

    $anonymous_like = $this->createUser([]);
    $this->assertFalse($shout->access('view', $anonymous_like));
    $this->assertFalse(Shout::create(['shoutbox' => $box->id()])->access('create', $anonymous_like));

    $reader = $this->createUser(['view shoutbox']);
    $this->assertTrue($shout->access('view', $reader));
    $this->assertFalse($unpublished->access('view', $reader));
    $this->assertFalse($shout->access('update', $reader));

    $writer = $this->createUser(['shoutbox shout']);
    $this->assertTrue(Shout::create(['shoutbox' => $box->id()])->access('create', $writer));

    $admin = $this->createUser(['administer shoutbox']);
    $this->assertTrue($unpublished->access('view', $admin));
    $this->assertTrue($shout->access('delete', $admin));
  }

}
