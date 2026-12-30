<?php

namespace ReusableAdminUi\Console;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'admin-ui:install
        {--force : Overwrite previously published package files}';

    protected $description = 'Publish Reusable Admin UI assets and configure Vite entry points.';

    private array $publishTags = [
        'admin-ui-config',
        'admin-ui-assets',
        'admin-ui-core',
        'admin-ui-auth',
    ];

    /**
     * Keep each page's CSS and JavaScript as an independent Vite entry.
     *
     * @var array<int, string>
     */
    private array $viteEntries = [
        'resources/css/app.css',
        'resources/js/app.js',
        'resources/css/pages/auth/login.css',
        'resources/js/pages/LoginPage.js',
        'resources/css/pages/auth/register.css',
        'resources/js/pages/RegisterPage.js',
        'resources/css/pages/auth/forgot-password.css',
        'resources/js/pages/ForgotPasswordPage.js',
    ];

    public function handle(): int
    {
        $this->info('Installing Reusable Admin UI assets...');

        foreach ($this->publishTags as $tag) {
            $options = ['--tag' => $tag];

            // Config and Host-owned starter entry files are never force-overwritten.
            // --force refreshes only package-managed asset copies under vendor/admin-ui.
            if ($this->option('force') && ! in_array($tag, ['admin-ui-config', 'admin-ui-auth'], true)) {
                $options['--force'] = true;
            }

            if ($this->call('vendor:publish', $options) !== self::SUCCESS) {
                $this->error("Publishing [{$tag}] failed.");
                return self::FAILURE;
            }
        }

        if (! $this->registerGlobalStyles() || ! $this->registerGlobalRuntime() || ! $this->updateViteConfig()) {
            $this->error('Assets were published, but frontend integration needs attention. See the messages above.');
            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Reusable Admin UI installation completed.');
        $this->line('Next, run: <fg=yellow>npm install bootstrap</>');
        $this->line('Then run: <fg=yellow>npm run build</>');
        $this->line('Bootstrap and Admin UI global CSS imports were added to resources/css/app.css.');
        $this->line('Login, Registration, and Forgot Password include OTP and Status dialogs. Post-login pages opt in per page.');

        return self::SUCCESS;
    }

    /**
     * Register Bootstrap and package-wide styles in the Host global CSS entry.
     * Existing Tailwind directives and Host styles are preserved; imports are
     * inserted once, before CSS directives such as @source and @theme.
     */
    private function registerGlobalStyles(): bool
    {
        $appCssPath = resource_path('css/app.css');

        if (! is_file($appCssPath) || ! is_readable($appCssPath)) {
            $this->error('Could not find resources/css/app.css. Create the standard Laravel Vite CSS entry first.');
            return false;
        }

        $contents = file_get_contents($appCssPath);

        if ($contents === false) {
            $this->error('Could not read resources/css/app.css.');
            return false;
        }

        $imports = [
            '@import "bootstrap/dist/css/bootstrap.min.css";',
            "@import './vendor/admin-ui/admin-ui.css';",
            "@import './vendor/admin-ui/sidebar-logo.css';",
            "@import './vendor/admin-ui/sidebar-variants.css';",
            "@import './vendor/admin-ui/main-header-alignment.css';",
            "@import './vendor/admin-ui/components/toast.css';",
            "@import './vendor/admin-ui/components/loader.css';",
            "@import './vendor/admin-ui/components/date-picker.css';",
        ];

        $missingImports = [];

        foreach ($imports as $import) {
            $path = preg_quote(trim(substr($import, 7), " \\t\\n\\r;\\\"'"), '/');

            if (! preg_match('/@import\\s+[\\\'"]' . $path . '[\\\'"]\\s*;/', $contents)) {
                $missingImports[] = $import;
            }
        }

        if ($missingImports === []) {
            $this->line('Bootstrap and Admin UI global CSS imports are already registered in app.css.');
            return true;
        }

        $addition = implode("\n", $missingImports) . "\n\n";

        // Keep Tailwind's entry first when the Laravel starter uses Tailwind.
        if (preg_match('/@import\\s+[\\\'"]tailwindcss[\\\'"]\\s*;/', $contents, $match, PREG_OFFSET_CAPTURE)) {
            $offset = $match[0][1] + strlen($match[0][0]);
            $updated = substr($contents, 0, $offset) . "\n" . $addition . ltrim(substr($contents, $offset), "\r\n");
        } else {
            $updated = $addition . ltrim($contents, "\\r\\n");
        }

        if (file_put_contents($appCssPath, $updated) === false) {
            $this->error('Could not update resources/css/app.css. Check file permissions.');
            return false;
        }

        $this->info('Registered Bootstrap and Admin UI global CSS imports in resources/css/app.css.');

        return true;
    }

    /**
     * The package's global runtime handles shared shell interactions only.
     * It does not import page modules, dialogs, or the API client.
     */
    private function registerGlobalRuntime(): bool
    {
        $appJsPath = resource_path('js/app.js');

        if (! is_file($appJsPath) || ! is_readable($appJsPath)) {
            $this->error('Could not find resources/js/app.js. Create the standard Laravel Vite JS entry first.');
            return false;
        }

        $contents = file_get_contents($appJsPath);

        if ($contents === false) {
            $this->error('Could not read resources/js/app.js.');
            return false;
        }

        // Register each global browser module independently. This is important
        // for existing applications that already have admin-ui.js registered:
        // a missing component module must still be added on a later install.
        $imports = [
            [
                'path' => './vendor/admin-ui/admin-ui.js',
                'label' => 'shared Admin UI runtime',
            ],
            [
                'path' => './vendor/admin-ui/components/DatePicker.js',
                'label' => 'Admin UI date picker',
            ],
        ];

        $missingImports = [];

        foreach ($imports as $import) {
            $path = preg_quote($import['path'], '~');

            if (! preg_match("~import\\s+['\\\"]" . $path . "['\\\"]\\s*;?~", $contents)) {
                $missingImports[] = $import;
            }
        }

        if ($missingImports === []) {
            $this->line('Global Admin UI runtime and component modules are already imported by app.js.');
            return true;
        }

        $lines = ["", "// Reusable Admin UI global runtime and component modules."];

        foreach ($missingImports as $import) {
            $lines[] = "import '" . $import['path'] . "';";
        }

        $updated = rtrim($contents) . "\n" . implode("\n", $lines) . "\n";

        if (file_put_contents($appJsPath, $updated) === false) {
            $this->error('Could not update resources/js/app.js. Check file permissions.');
            return false;
        }

        foreach ($missingImports as $import) {
            $this->info('Registered ' . $import['label'] . ' in resources/js/app.js.');
        }

        return true;
    }

    /**
     * Add missing entries only when the Vite input is a simple, unambiguous
     * array of quoted string literals. Custom JavaScript expressions and
     * unsupported syntax are left untouched and receive manual instructions.
     */
    private function updateViteConfig(): bool
    {
        $viteConfigPath = base_path('vite.config.js');

        if (! is_file($viteConfigPath) || ! is_readable($viteConfigPath)) {
            $this->warn('Vite configuration was not found or is not readable. No Vite file was changed.');
            $this->printManualViteInstructions();
            return true;
        }

        $contents = file_get_contents($viteConfigPath);

        if ($contents === false) {
            $this->warn('Could not read vite.config.js. No Vite file was changed.');
            $this->printManualViteInstructions();
            return true;
        }

        $array = $this->findSimpleViteInputArray($contents);

        if ($array === null) {
            $this->warn('Could not safely identify one supported Vite input array. vite.config.js was left unchanged.');
            $this->printManualViteInstructions();
            return true;
        }

        $entries = substr($contents, $array['open'] + 1, $array['close'] - $array['open'] - 1);
        $missingEntries = [];

        foreach ($this->viteEntries as $entry) {
            if (! str_contains($entries, "'" . $entry . "'") && ! str_contains($entries, '"' . $entry . '"')) {
                $missingEntries[] = $entry;
            }
        }

        if ($missingEntries === []) {
            $this->line('Vite already contains all required Admin UI entries.');
            return true;
        }

        $trimmedEntries = rtrim($entries);
        $needsComma = $trimmedEntries !== '' && ! str_ends_with($trimmedEntries, ',');
        $addition = $needsComma ? ',' : '';
        $addition .= ($trimmedEntries === '' ? "\n" : "\n        ");
        $addition .= "// Reusable Admin UI page entries";

        foreach ($missingEntries as $entry) {
            $addition .= "\n        '" . $entry . "',";
        }

        $addition .= "\n    ";

        $updated = substr($contents, 0, $array['close'])
            . $addition
            . substr($contents, $array['close']);

        if (file_put_contents($viteConfigPath, $updated) === false) {
            $this->warn('Could not update vite.config.js. No further Vite changes were attempted.');
            $this->printManualViteInstructions();
            return true;
        }

        $this->info('Added ' . count($missingEntries) . ' missing Vite entr' . (count($missingEntries) === 1 ? 'y' : 'ies') . '.');

        return true;
    }

    /**
     * Locate exactly one input: [...] property while ignoring strings/comments.
     * Only a plain array containing quoted string literals is auto-editable.
     *
     * @return array{open: int, close: int}|null
     */
    private function findSimpleViteInputArray(string $contents): ?array
    {
        $length = strlen($contents);
        $candidates = [];

        for ($i = 0; $i < $length;) {
            if ($this->isJavaScriptWhitespace($contents[$i])) {
                $i++;
                continue;
            }

            if (substr($contents, $i, 2) === '//') {
                $newline = strpos($contents, "\n", $i + 2);
                $i = $newline === false ? $length : $newline + 1;
                continue;
            }

            if (substr($contents, $i, 2) === '/*') {
                $end = strpos($contents, '*/', $i + 2);
                if ($end === false) {
                    return null;
                }
                $i = $end + 2;
                continue;
            }

            if ($contents[$i] === "'" || $contents[$i] === '"') {
                $stringEnd = $this->skipJavaScriptString($contents, $i);
                if ($stringEnd === null) {
                    return null;
                }
                $i = $stringEnd + 1;
                continue;
            }

            if ($this->isJavaScriptIdentifierStart($contents[$i])) {
                $start = $i;
                $i++;

                while ($i < $length && $this->isJavaScriptIdentifierPart($contents[$i])) {
                    $i++;
                }

                if (substr($contents, $start, $i - $start) !== 'input') {
                    continue;
                }

                $cursor = $this->skipJavaScriptTrivia($contents, $i);
                if ($cursor === null || ($contents[$cursor] ?? '') !== ':') {
                    continue;
                }

                $cursor = $this->skipJavaScriptTrivia($contents, $cursor + 1);
                if ($cursor === null || ($contents[$cursor] ?? '') !== '[') {
                    continue;
                }

                $close = $this->findJavaScriptArrayClose($contents, $cursor);
                if ($close === null) {
                    return null;
                }

                $body = substr($contents, $cursor + 1, $close - $cursor - 1);
                if (! $this->isSimpleViteInputList($body)) {
                    return null;
                }

                $candidates[] = ['open' => $cursor, 'close' => $close];
                $i = $close + 1;
                continue;
            }

            $i++;
        }

        return count($candidates) === 1 ? $candidates[0] : null;
    }

    private function findJavaScriptArrayClose(string $contents, int $open): ?int
    {
        $depth = 1;
        $length = strlen($contents);

        for ($i = $open + 1; $i < $length; $i++) {
            $char = $contents[$i];
            $next = $contents[$i + 1] ?? '';

            if ($char === "'" || $char === '"') {
                $i = $this->skipJavaScriptString($contents, $i);
                if ($i === null) {
                    return null;
                }
                $i--;
                continue;
            }

            if ($char === '`') {
                return null;
            }

            if ($char === '/' && $next === '/') {
                $newline = strpos($contents, "\n", $i + 2);
                if ($newline === false) {
                    return null;
                }
                $i = $newline;
                continue;
            }

            if ($char === '/' && $next === '*') {
                $end = strpos($contents, '*/', $i + 2);
                if ($end === false) {
                    return null;
                }
                $i = $end + 1;
                continue;
            }

            if ($char === '[') {
                $depth++;
            } elseif ($char === ']') {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }

        return null;
    }

    private function isSimpleViteInputList(string $contents): bool
    {
        return preg_match(
            '/^\s*(?:(?:\'(?:\\\\.|[^\'\\\\])*\'|"(?:\\\\.|[^"\\\\])*")\s*,\s*)*(?:(?:\'(?:\\\\.|[^\'\\\\])*\'|"(?:\\\\.|[^"\\\\])*")\s*,?\s*)?$/s',
            $contents
        ) === 1;
    }

    private function skipJavaScriptString(string $contents, int $start): ?int
    {
        $quote = $contents[$start];
        $length = strlen($contents);

        for ($i = $start + 1; $i < $length; $i++) {
            if ($contents[$i] === '\\') {
                $i++;
            } elseif ($contents[$i] === $quote) {
                return $i;
            }
        }

        return null;
    }

    private function skipJavaScriptTrivia(string $contents, int $start): ?int
    {
        $length = strlen($contents);
        $i = $start;

        while ($i < $length) {
            if ($this->isJavaScriptWhitespace($contents[$i])) {
                $i++;
                continue;
            }

            if (substr($contents, $i, 2) === '//') {
                $newline = strpos($contents, "\n", $i + 2);
                if ($newline === false) {
                    return null;
                }
                $i = $newline + 1;
                continue;
            }

            if (substr($contents, $i, 2) === '/*') {
                $end = strpos($contents, '*/', $i + 2);
                if ($end === false) {
                    return null;
                }
                $i = $end + 2;
                continue;
            }

            break;
        }

        return $i;
    }

    private function isJavaScriptWhitespace(string $char): bool
    {
        return $char === ' ' || $char === "\t" || $char === "\n" || $char === "\r";
    }

    private function isJavaScriptIdentifierStart(string $char): bool
    {
        return ctype_alpha($char) || $char === '_' || $char === '$';
    }

    private function isJavaScriptIdentifierPart(string $char): bool
    {
        return ctype_alnum($char) || $char === '_' || $char === '$';
    }

    private function printManualViteInstructions(): void
    {
        $this->line('Add these entries to the input array inside laravel({ ... }) in vite.config.js:');

        foreach ($this->viteEntries as $entry) {
            $this->line("  '" . $entry . "',");
        }

        $this->line('Keep all existing Vite entries and plugins. Then run: <fg=yellow>npm run build</>');
    }
}
