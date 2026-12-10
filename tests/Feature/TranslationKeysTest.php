<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

/**
 * A view must never print a key like "site.footer.rights" at a visitor.
 * Every literal key used in a blade file has to exist in the Arabic file.
 */
class TranslationKeysTest extends TestCase
{
    public function test_every_key_used_in_a_view_exists_in_arabic(): void
    {
        $missing = [];

        $files = [
            new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path('resources/views'))),
            new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path('app'))),
        ];

        foreach ($files as $set) {
        foreach ($set as $file) {
            if (! $file->isFile() || ! (str_ends_with($file->getFilename(), '.blade.php') || str_ends_with($file->getFilename(), '.php'))) {
                continue;
            }

            $source = file_get_contents($file->getPathname());
            preg_match_all("/__\('([a-z0-9_.]+)'/i", $source, $matches);

            foreach (array_unique($matches[1]) as $key) {
                if (str_ends_with($key, '.') || str_ends_with($key, '_')) {
                    continue; // built at runtime, e.g. site.alcohol.status.$type
                }

                if (! Lang::has($key, 'ar')) {
                    $missing[] = str_replace(base_path().'/', '', $file->getPathname()).' → '.$key;
                }
            }
        }
        }

        $missing = array_values(array_unique($missing));
        file_put_contents('/tmp/missing_keys.json', json_encode($missing));

        $this->assertSame([], $missing, "Keys used in views but missing from lang/ar:\n".implode("\n", $missing));
    }
}
