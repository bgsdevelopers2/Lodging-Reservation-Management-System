<?php
/**
 * Environment loader for local .env and Render runtime variables.
 * Never overwrites variables already defined in the server/container environment.
 */

if (!function_exists('load_env_file')) {
    function load_env_file(string $path): void
    {
        if (!is_file($path)) {
            return;
        }

        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (str_starts_with($trimmed, 'export ')) {
                $trimmed = trim(substr($trimmed, 7));
            }

            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $eqPos));
            $val = trim(substr($trimmed, $eqPos + 1));

            if ($key === '') {
                continue;
            }

            if (
                (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                (str_starts_with($val, "'") && str_ends_with($val, "'"))
            ) {
                $val = substr($val, 1, -1);
            } else {
                $hashPos = strpos($val, ' #');
                if ($hashPos !== false) {
                    $val = rtrim(substr($val, 0, $hashPos));
                }
            }

            // Never overwrite existing environment variables (e.g., Render env vars)
            if (getenv($key) !== false || array_key_exists($key, $_ENV) || array_key_exists($key, $_SERVER)) {
                continue;
            }

            $_ENV[$key] = $val;
            $_SERVER[$key] = $val;
            @putenv("{$key}={$val}");
        }
    }
}

if (!function_exists('env_val')) {
    function env_val(string $key, ?string $default = null): ?string
    {
        if (array_key_exists($key, $_ENV) && $_ENV[$key] !== '') {
            return (string) $_ENV[$key];
        }
        if (array_key_exists($key, $_SERVER) && $_SERVER[$key] !== '') {
            return (string) $_SERVER[$key];
        }
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return (string) $val;
        }
        return $default;
    }
}

if (!function_exists('env_cf')) {
    /**
     * Resolve Cloudflare environment variable supporting both CLOUDFLARE_* and CF_* names.
     */
    function env_cf(string $suffix, ?string $default = null): ?string
    {
        $suffix = ltrim(strtoupper($suffix), '_');
        $cloudflareVal = env_val('CLOUDFLARE_' . $suffix);
        if ($cloudflareVal !== null) {
            return $cloudflareVal;
        }
        $cfVal = env_val('CF_' . $suffix);
        if ($cfVal !== null) {
            return $cfVal;
        }
        return $default;
    }
}

load_env_file(dirname(__DIR__) . '/.env');
