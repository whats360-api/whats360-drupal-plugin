<?php

declare(strict_types=1);

namespace Drupal\Tests\whats360_order_alerts\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\whats360_order_alerts\Service\TemplateRenderer;

/**
 * Tests the template rendering rules ported from the Whats360 plugins.
 *
 * @group whats360_order_alerts
 * @coversDefaultClass \Drupal\whats360_order_alerts\Service\TemplateRenderer
 */
class TemplateRendererTest extends UnitTestCase {

  /**
   * The renderer.
   */
  protected TemplateRenderer $renderer;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->renderer = new TemplateRenderer();
  }

  /**
   * Every supported placeholder is replaced.
   */
  public function testPlaceholders(): void {
    $template = "{site_name}|{customer_name}|{order_number}|{order_total}|{order_status}|{tracking_link}|{customer_phone}";
    $variables = [
      '{site_name}' => 'Shop',
      '{customer_name}' => 'Ahmed',
      '{order_number}' => '1042',
      '{order_total}' => '1,250.00 EGP',
      '{order_status}' => 'Completed',
      '{tracking_link}' => 'https://track.example/1',
      '{customer_phone}' => '201030741766',
    ];
    $this->assertSame(
      'Shop|Ahmed|1042|1,250.00 EGP|Completed|https://track.example/1|201030741766',
      $this->renderer->render($template, $variables)
    );
  }

  /**
   * A line whose only value is empty is dropped whole.
   */
  public function testEmptyLineIsDropped(): void {
    $template = "Hello {customer_name}, your order shipped.\nYou can follow it here: {tracking_link}\nThank you!";
    $rendered = $this->renderer->render($template, [
      '{customer_name}' => 'Ahmed',
      '{tracking_link}' => '',
    ]);
    $this->assertStringNotContainsString('follow it here', $rendered);
    $this->assertStringContainsString('Thank you!', $rendered);
    $this->assertSame("Hello Ahmed, your order shipped.\nThank you!", $rendered);
  }

  /**
   * A label before an empty value goes with it.
   */
  public function testEmptyLabelIsDropped(): void {
    $rendered = $this->renderer->render(
      'Order {order_number}. Total: {order_total}.',
      ['{order_number}' => '1042', '{order_total}' => '']
    );
    $this->assertSame('Order 1042.', $rendered);
  }

  /**
   * An empty customer name reads as a stand-in, never "Hi ,".
   */
  public function testEmptyCustomerNameFallsBack(): void {
    $this->assertSame('Hello there, welcome.', $this->renderer->render('Hello {customer_name}, welcome.', ['{customer_name}' => ''], 'en'));
    $this->assertSame('مرحبًا عميلنا العزيز، أهلاً.', $this->renderer->render('مرحبًا {customer_name}، أهلاً.', ['{customer_name}' => ''], 'ar'));
  }

  /**
   * A double-braced placeholder means the same thing.
   */
  public function testDoubleBraces(): void {
    $this->assertSame('Order 1042', $this->renderer->render('Order {{order_number}}', ['{order_number}' => '1042']));
  }

  /**
   * HTML in a value is flattened to text.
   */
  public function testHtmlValueIsPlainText(): void {
    $rendered = $this->renderer->render('{customer_name}', ['{customer_name}' => '<script>alert(1)</script>Ahmed']);
    $this->assertStringNotContainsString('<script>', $rendered);
    $this->assertStringContainsString('Ahmed', $rendered);
  }

  /**
   * A message that has nothing to say is reported.
   *
   * @dataProvider problemProvider
   */
  public function testProblem(string $text, string $expected): void {
    $this->assertSame($expected, $this->renderer->problem($text));
  }

  /**
   * Data for testProblem().
   */
  public static function problemProvider(): array {
    return [
      ['', 'empty'],
      ['   ', 'empty'],
      ['Order {order_number}', 'unresolved'],
      ['12345 !!!', 'no_words'],
      ['Order 1042', ''],
      ['طلب 1042', ''],
    ];
  }

  /**
   * The placeholder list matches the Whats360 plugins.
   */
  public function testPlaceholderList(): void {
    $this->assertSame([
      '{site_name}',
      '{customer_name}',
      '{order_number}',
      '{order_total}',
      '{order_status}',
      '{tracking_link}',
      '{customer_phone}',
    ], array_keys($this->renderer->placeholderList()));
  }

}
