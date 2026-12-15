<?php

namespace Tests\Unit;

use Tests\TestCase;

/** Unit tests: the Tagalog translation file is well formed. */
class TranslationFileTest extends TestCase
{
    private function tagalog(): array
    {
        $json = json_decode(file_get_contents(lang_path('tl.json')), true);
        $this->assertIsArray($json, 'lang/tl.json is not valid JSON');

        return $json;
    }

    public function test_no_translation_is_empty(): void
    {
        foreach ($this->tagalog() as $english => $tagalog) {
            $this->assertNotSame('', trim((string) $tagalog), "Empty translation for: $english");
        }
    }

    public function test_placeholders_are_kept_in_every_translation(): void
    {
        foreach ($this->tagalog() as $english => $tagalog) {
            preg_match_all('/:[a-z_]+/', $english, $found);
            foreach ($found[0] as $placeholder) {
                $this->assertStringContainsString($placeholder, $tagalog, "$placeholder is missing in the translation of: $english");
            }
        }
    }

    public function test_validation_messages_exist_in_tagalog(): void
    {
        $messages = require lang_path('tl/validation.php');

        $this->assertArrayHasKey('required', $messages);
        $this->assertStringContainsString(':attribute', $messages['required']);
        $this->assertArrayHasKey('email', $messages['attributes']);
    }
}
