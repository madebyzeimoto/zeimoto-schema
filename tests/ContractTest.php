<?php
// ==========================================================
// Tests :: Schema Contracts
// ==========================================================
//
// Exercises the plugin's public JSON-LD behavior with fixtures.
//
// ==========================================================

declare(strict_types=1);

namespace Zeimoto\Schema\Tests;

use Kirby\Cms\Page;
use Kirby\Data\Json;
use Kirby\Data\Yaml;
use Kirby\Toolkit\I18n;
use Zeimoto\Schema\Schema;

final class ContractTest extends PluginTestCase
{
  public function testNonIndexablePagesEmitNoSchema(): void
  {
    $this->app(site: ["content" => ["indexingStatus" => "false"]]);
    $page = new Page(["slug" => "ordinary", "content" => ["indexingStatus" => "true"]]);

    self::assertSame("", (new Schema($page, compute($page)))->render());
  }

  public function testFaqsAreEmittedForAnyIndexableTemplate(): void
  {
    $app = $this->app(site: ["content" => ["indexingStatus" => "true"]]);
    $page = new Page([
      "slug" => "contact",
      "template" => "contact",
      "content" => [
        "title" => "Contact",
        "indexingStatus" => "true",
        "faqs" => [["question" => "Question?", "answer" => "Answer."]],
      ],
    ]);

    $html = (new Schema($page, compute($page)))->render();

    self::assertStringContainsString('"@type": "FAQPage"', $html);
    self::assertStringContainsString('"name": "Question?"', $html);
    self::assertStringContainsString('"text": "Answer."', $html);
  }

  public function testArticleGraphIncludesSafeJsonLdAndSharedNodes(): void
  {
    $this->app(site: ["content" => ["title" => "Site", "indexingStatus" => "true"]]);
    $page = new Page([
      "slug" => "story",
      "content" => ["title" => "A </script> story", "schemaType" => "Article", "indexingStatus" => "true"],
    ]);

    $html = (new Schema($page, compute($page)))->render();

    self::assertStringContainsString('"@type": "Article"', $html);
    self::assertStringContainsString('"@type": "WebSite"', $html);
    self::assertStringContainsString('"@type": "BreadcrumbList"', $html);
    self::assertStringNotContainsString("</script> story", $html);
    self::assertStringContainsString("\\u003C/script\\u003E", $html);
  }

  public function testBlueprintTextUsesTranslationKeys(): void
  {
    $app = $this->app();
    $core = Json::read($app->root("i18n:translations") . "/en.json");
    $properties = ["label", "title", "name", "help", "placeholder", "empty", "text"];
    // Children of these keys are names chosen by the blueprint, not properties.
    $names = ["fields", "tabs", "columns", "sections", "fieldsets", "options"];
    $problems = [];
    $check = function (string $file, string $key, mixed $value, bool $toggle = false) use (&$check, &$problems, $core): void {
      // A toggle's text is a list of two values, each translated separately.
      if ($key === "text" && is_array($value) && array_is_list($value)) {
        foreach ($value as $item) {
          $check($file, $key, $item, true);
        }
        return;
      }
      $text = is_array($value) && array_keys($value) === ["*"] ? $value["*"] : $value;
      // Kirby's words for a state can read wrongly beside the plugin's, such as
      // German "Gesperrt" for disabled, so the plugin owns both toggle words.
      if ($toggle && is_string($text) && array_key_exists($text, $core)) {
        $problems[] = $file . ": " . $key . " " . json_encode($value) . " is a Kirby core key";
        return;
      }
      if (!is_string($text) || I18n::translate($text, null, "en") === null) {
        $problems[] = $file . ": " . $key . " " . json_encode($value);
      }
    };
    $walk = function (array $data, string $file, bool $named = false) use (&$walk, $check, $properties, $names): void {
      foreach ($data as $key => $value) {
        if (!$named && in_array($key, $properties, true) && $value !== false) {
          $check($file, $key, $value);
          continue;
        }
        if (is_array($value)) {
          $walk($value, $file, !$named && in_array($key, $names, true));
        }
      }
    };
    $root = dirname(__DIR__) . "/blueprints";
    $files = 0;
    foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
      if ($file->getExtension() === "yml") {
        $walk(Yaml::read($file->getPathname()), substr($file->getPathname(), strlen($root) + 1));
        $files++;
      }
    }

    self::assertGreaterThan(0, $files);
    self::assertSame([], $problems);
  }
}
