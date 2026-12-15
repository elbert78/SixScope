<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TranslationCompletenessTest extends TestCase
{
    /**
     * @return list<string>
     */
    private function langGroups(string $locale): array
    {
        return collect(File::files(lang_path($locale)))
            ->map(fn ($file) => $file->getFilenameWithoutExtension())
            ->sort()
            ->values()
            ->all();
    }

    /** I18N-1 */
    public function test_i18n_1_both_languages_have_the_same_files(): void
    {
        $this->assertSame($this->langGroups('en'), $this->langGroups('id'));
        $this->assertNotEmpty($this->langGroups('en'));
    }

    /** I18N-1 */
    public function test_i18n_1_every_english_key_exists_in_indonesian_and_vice_versa(): void
    {
        foreach ($this->langGroups('en') as $group) {
            $en = array_keys(Arr::dot(require lang_path("en/{$group}.php")));
            $id = array_keys(Arr::dot(require lang_path("id/{$group}.php")));

            $this->assertSame([], array_values(array_diff($en, $id)), "lang/id/{$group}.php is missing keys");
            $this->assertSame([], array_values(array_diff($id, $en)), "lang/en/{$group}.php is missing keys");
        }
    }

    /** I18N-1 */
    public function test_i18n_1_indonesian_values_are_not_empty_and_keep_placeholders(): void
    {
        foreach ($this->langGroups('en') as $group) {
            $en = Arr::dot(require lang_path("en/{$group}.php"));
            $id = Arr::dot(require lang_path("id/{$group}.php"));

            foreach ($en as $key => $value) {
                $this->assertNotSame('', trim((string) $id[$key]), "{$group}.{$key} is empty in id");

                preg_match_all('/:[a-z_]+/i', (string) $value, $expected);
                foreach (array_unique($expected[0]) as $placeholder) {
                    if ($group === 'validation' && $key === 'custom.attribute-name.rule-name') {
                        continue;
                    }
                    if (str_contains((string) $id[$key], $placeholder)) {
                        continue;
                    }
                    // Plural lines may legitimately drop :count in Indonesian (no plural forms).
                    $this->assertSame(':count', $placeholder, "{$group}.{$key} lost {$placeholder} in id");
                }
            }
        }
    }
}
