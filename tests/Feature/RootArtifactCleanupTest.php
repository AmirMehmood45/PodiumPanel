<?php

namespace Tests\Feature;

use Tests\TestCase;

class RootArtifactCleanupTest extends TestCase
{
    public function test_repair_and_test_artifacts_are_not_present_in_project_root(): void
    {
        $forbiddenFiles = [
            'find_orphans.php',
            'fix_methods.php',
            'test_blade.php',
        ];

        foreach ($forbiddenFiles as $file) {
            $this->assertFileDoesNotExist(base_path($file));
        }

        $this->assertSame([], glob(base_path('test_view*.html')));
    }
}
