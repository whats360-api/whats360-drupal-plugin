<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Service;

use Drupal\Component\Utility\Html;

/**
 * Fills a message template.
 *
 * The rules are the ones the Whats360 WordPress and Joomla plugins use, so a
 * template written for one of them renders the same way here:
 * - a placeholder may be written {name} or {{name}};
 * - in a template of several lines, a line whose value is empty goes whole, so
 *   "Track it here: {tracking_link}" leaves no dangling label;
 * - a label before an empty value goes with it, at the start of the text or
 *   after a sentence mark;
 * - an empty customer name reads "there" / "عميلنا العزيز", never "Hi ,".
 */
class TemplateRenderer {

  /**
   * Renders a template.
   *
   * @param string $template
   *   The template text.
   * @param array $variables
   *   Values keyed by placeholder name, with or without braces.
   * @param string $language
   *   The language code, used for the customer name fallback.
   *
   * @return string
   *   The rendered text.
   */
  public function render(string $template, array $variables, string $language = 'en'): string {
    $text = (string) preg_replace('/\{\{([A-Za-z0-9_]+)\}\}/', '{$1}', $template);

    $replace = [];
    foreach ($variables as $key => $value) {
      $name = trim((string) $key, '{}');
      $replace['{' . $name . '}'] = is_scalar($value) ? $this->toPlainText((string) $value) : '';
    }

    if (!isset($replace['{site_name}'])) {
      $replace['{site_name}'] = '';
    }

    if (array_key_exists('{customer_name}', $replace) && trim($replace['{customer_name}']) === '') {
      $replace['{customer_name}'] = $this->nameFallback($language);
    }

    $text = $this->dropEmptyLines($text, $replace);
    $text = $this->dropEmptyLabels($text, $replace);

    $text = strtr($text, $replace);

    // A value may itself contain a placeholder; at most three passes, and a
    // value that contains its own placeholder cannot loop.
    for ($pass = 0; $pass < 3; $pass++) {
      $swapped = strtr($text, $replace);
      if ($swapped === $text) {
        break;
      }
      $text = $swapped;
    }

    $text = (string) preg_replace("/\n{3,}/u", "\n\n", $text);
    return trim($text);
  }

  /**
   * Drops lines that hold an empty value, keeping the first line.
   */
  protected function dropEmptyLines(string $text, array $replace): string {
    $lines = preg_split('/\R/u', $text);
    if (!is_array($lines) || count($lines) < 2) {
      return $text;
    }
    $kept = [];
    foreach ($lines as $index => $line) {
      $drop = FALSE;
      if ($index !== 0 && preg_match_all('/\{[a-z_]+\}/', $line, $found)) {
        foreach ($found[0] as $holder) {
          if (array_key_exists($holder, $replace) && trim($replace[$holder]) === '') {
            $drop = TRUE;
            break;
          }
        }
      }
      if (!$drop) {
        $kept[] = $line;
      }
    }
    return $kept === [] ? $text : implode("\n", $kept);
  }

  /**
   * Drops a label whose value is empty, before anything is substituted.
   */
  protected function dropEmptyLabels(string $text, array $replace): string {
    foreach ($replace as $key => $value) {
      if ($value !== '') {
        continue;
      }
      $text = (string) preg_replace(
        '/(^|[.!?।]\s+)[\p{L}\p{M} ]{2,24}:\s*' . preg_quote((string) $key, '/') . '\s*[.،।!?]?/u',
        '$1',
        $text
      );
    }
    return $text;
  }

  /**
   * Why a finished message must not be sent, or an empty string when it can go.
   *
   * @param string $text
   *   The message after the variables were filled.
   *
   * @return string
   *   'empty', 'unresolved', 'no_words' or ''.
   */
  public function problem(string $text): string {
    if (trim($text) === '') {
      return 'empty';
    }
    if (preg_match('/\{[A-Za-z0-9_]+\}/', $text)) {
      return 'unresolved';
    }
    $words = (string) preg_replace('/[^\p{L}\p{M}]+/u', '', $text);
    if ($words === '') {
      return 'no_words';
    }
    return '';
  }

  /**
   * The stand-in for an empty customer name.
   */
  public function nameFallback(string $language): string {
    $words = [
      'ar' => 'عميلنا العزيز',
      'en' => 'there',
    ];
    return $words[$language] ?? 'there';
  }

  /**
   * Converts a value to plain text, so HTML in order data cannot leak out.
   */
  protected function toPlainText(string $value): string {
    if ($value === '') {
      return '';
    }
    if (str_contains($value, '<') || str_contains($value, '&')) {
      return trim(Html::decodeEntities(strip_tags($value)));
    }
    return $value;
  }

  /**
   * The placeholders the order events support.
   *
   * @return array
   *   Placeholder => label.
   */
  public function placeholderList(): array {
    return [
      '{site_name}' => 'Site name',
      '{customer_name}' => 'Customer name',
      '{order_number}' => 'Order number',
      '{order_total}' => 'Order total, with currency',
      '{order_status}' => 'Order status',
      '{tracking_link}' => 'Tracking link, when the store provides one',
      '{customer_phone}' => 'Customer phone, can be used as the recipient',
    ];
  }

}
