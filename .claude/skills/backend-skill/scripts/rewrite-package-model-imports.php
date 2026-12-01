<?php

/**
 * Backend Skill scaffold helper: rewrites vendor package model imports and
 * prepares the skeleton DatabaseSeeder in a freshly scaffolded project.
 *
 * Called by scripts/scaffold.sh (twice: once after template application,
 * once after the Spatie vendor:publish step). Idempotent: replacing
 * already-replaced strings is a no-op, so calling it again is safe.
 *
 * Why PHP instead of sed: the backslash-rich patterns sed would need
 * (App\Models\..., Spatie\Permission\Models\...) are shell-escape fragile
 * across environments; PHP string literals here have no shell layer to
 * pass through.
 *
 * Usage:
 *   php rewrite-package-model-imports.php <project-path>
 *
 * Exit codes: 0 all rewrites verified, 1 a rewrite failed verification.
 */

if ($argc < 2) {
    fwrite(STDERR, "ERROR: usage: php rewrite-package-model-imports.php <project-path>\n");
    exit(1);
}

$projectPath = rtrim($argv[1], '/\\');
$failures = [];

/**
 * Apply a list of exact string replacements to a file, then verify that a
 * required marker exists and a forbidden marker does not.
 */
function rewriteFile(string $file, array $replacements, array $mustContain, array $mustNotContain): string
{
    if (! file_exists($file)) {
        return "missing file: {$file}";
    }

    $content = file_get_contents($file);
    foreach ($replacements as $from => $to) {
        if ($from !== $to && str_contains($content, $from)) {
            $content = str_replace($from, $to, $content);
        }
    }
    file_put_contents($file, $content);

    foreach ($mustContain as $marker) {
        if (! str_contains($content, $marker)) {
            return "{$file} does not contain: {$marker}";
        }
    }
    foreach ($mustNotContain as $marker) {
        if (str_contains($content, $marker)) {
            return "{$file} still contains: {$marker}";
        }
    }

    return '';
}

// --- 1. DatabaseSeeder: re-enable model events and register the Passport
//        client seeder ---
// Two lifecycle-required transformations of the skeleton file (the
// skeleton's `use App\Models\User;` import already matches the approved
// single User model location, so no import rewrite is needed):
//   a. Remove WithoutModelEvents: the trait suppresses Eloquent events, so
//      the User model's `creating` hook never fires and seeded users are
//      inserted without their required uuid (MySQL error 1364). It also
//      breaks the scaffold-installed AuthTest, which bootstraps through
//      RefreshDatabase + seeding in the test database.
//   b. Register PassportClientSeeder: it is the single authoritative
//      creator of the personal access client AND the public First Party
//      PKCE Client (references/authentication.md, Token Lifecycle), and the
//      lifecycle tests resolve the PKCE client through it (both the main
//      and the test database receive the clients through seeding).
$databaseSeeder = $projectPath.'/database/seeders/DatabaseSeeder.php';
if (file_exists($databaseSeeder)) {
    $content = file_get_contents($databaseSeeder);
    if (! str_contains($content, 'PassportClientSeeder::class')) {
        $content = str_replace(
            "    public function run(): void\n    {\n",
            "    public function run(): void\n    {\n".
            "        \$this->call([\n".
            "            PassportClientSeeder::class,\n".
            "        ]);\n\n",
            $content
        );
    }
    file_put_contents($databaseSeeder, $content);
}
$result = rewriteFile(
    $databaseSeeder,
    [
        "use Illuminate\Database\Console\Seeds\WithoutModelEvents;\n" => '',
        "    use WithoutModelEvents;\n\n" => '',
    ],
    ['use App\Models\User;', 'PassportClientSeeder::class'],
    ['WithoutModelEvents']
);
if ($result !== '') {
    $failures[] = $result;
}

// --- 2. config/permission.php: point Spatie at the extended App\Models models ---
// The file exists only after the Spatie vendor:publish step; skip silently
// before that (the scaffold calls this helper again after publishing).
$permissionConfig = $projectPath.'/config/permission.php';
if (file_exists($permissionConfig)) {
    // The published Spatie 6 import block, replaced by the approved block.
    $spatieImportBlock =
        "use Spatie\\Permission\\DefaultTeamResolver;\n".
        "use Spatie\\Permission\\Models\\Permission;\n".
        "use Spatie\\Permission\\Models\\Role;";
    $approvedImportBlock =
        "use App\\Models\\Permission;\n".
        "use App\\Models\\Role;\n".
        "use Spatie\\Permission\\DefaultTeamResolver;";

    // Per-line fallbacks for other Spatie 6.x import orderings, plus the
    // inline FQCN forms should a future version stop shipping imports.
    $replacements = [
        $spatieImportBlock => $approvedImportBlock,
        'use Spatie\\Permission\\Models\\Permission;' => 'use App\\Models\\Permission;',
        'use Spatie\\Permission\\Models\\Role;' => 'use App\\Models\\Role;',
        "'permission' => \\Spatie\\Permission\\Models\\Permission::class," => "'permission' => App\\Models\\Permission::class,",
        "'role' => \\Spatie\\Permission\\Models\\Role::class," => "'role' => App\\Models\\Role::class,",
    ];

    $result = rewriteFile(
        $permissionConfig,
        $replacements,
        [
            'use App\\Models\\Permission;',
            'use App\\Models\\Role;',
            "'permission' => Permission::class,",
            "'role' => Role::class,",
        ],
        [
            'use Spatie\\Permission\\Models\\Permission;',
            'use Spatie\\Permission\\Models\\Role;',
            "'permission' => \\Spatie\\Permission\\Models\\Permission::class,",
            "'role' => \\Spatie\\Permission\\Models\\Role::class,",
        ]
    );
    if ($result !== '') {
        $failures[] = $result;
    }
}

if ($failures !== []) {
    fwrite(STDERR, "ERROR: rewrite-package-model-imports.php failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, "  - {$failure}\n");
    }
    exit(1);
}

exit(0);
