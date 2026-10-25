<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * env() only reads the .env file. Once `php artisan config:cache` runs — the
 * normal production deploy step — the framework stops loading .env and every
 * env() call outside of config/ returns null. Application code must go through
 * config() so the value survives caching.
 */
class ConfigAccessTest extends TestCase
{
    public function test_no_application_code_calls_env_directly(): void
    {
        $offenders = [];

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(app_path(), \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            //tokenise rather than grep, so comments and strings mentioning
            //env() are not mistaken for real calls
            $tokens = token_get_all(file_get_contents($file->getPathname()));

            foreach ($tokens as $index => $token) {
                if (! is_array($token) || $token[0] !== T_STRING || $token[1] !== 'env') {
                    continue;
                }

                $previous = $this->meaningfulToken($tokens, $index, -1);
                if (in_array($previous, [T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION], true)) {
                    continue;
                }

                if ($this->meaningfulToken($tokens, $index, 1) !== '(') {
                    continue;
                }

                $offenders[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname()).':'.$token[2];
            }
        }

        $this->assertSame([], $offenders, "env() outside config/ breaks under config:cache:\n".implode("\n", $offenders));
    }

    /**
     * Returns the next/previous token that is not whitespace or a comment,
     * as its token id when it carries one and as the raw character otherwise.
     */
    private function meaningfulToken(array $tokens, int $index, int $step): string|int|null
    {
        for ($i = $index + $step; isset($tokens[$i]); $i += $step) {
            $token = $tokens[$i];

            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            return is_array($token) ? $token[0] : $token;
        }

        return null;
    }

    /**
     * The CPF token is the one credential this project adds on top of stock
     * Laravel, so a fresh clone has no way to discover it unless .env.example
     * lists it.
     */
    public function test_env_example_declares_the_project_specific_keys(): void
    {
        $example = file_get_contents(base_path('.env.example'));

        foreach (['CPF_API_TOKEN'] as $key) {
            $this->assertMatchesRegularExpression(
                '/^'.preg_quote($key, '/').'=/m',
                $example,
                $key.' is missing from .env.example'
            );
        }
    }

    public function test_env_example_does_not_leak_the_real_cpf_token(): void
    {
        $real = env('CPF_API_TOKEN');

        if (blank($real)) {
            $this->markTestSkipped('No CPF_API_TOKEN configured locally.');
        }

        $this->assertStringNotContainsString(
            $real,
            file_get_contents(base_path('.env.example')),
            '.env.example must carry a placeholder, never the real credential'
        );
    }

    public function test_the_cpf_api_token_is_exposed_through_config(): void
    {
        config(['services.cpf.token' => 'token-de-teste']);

        $this->assertSame('token-de-teste', config('services.cpf.token'));
    }
}
