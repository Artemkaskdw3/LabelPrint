<?php

namespace App;

class Helper
{
    public static function setenv(string $path): void
    {
        $env = parse_ini_file($path);
        if (is_array($env)) {
            /** @psalm-var string|string $value */

            foreach ($env as $name => $value) {
                /** @psalm-var string|string $value */
                if (getenv(strval($name)) === "") {
                    putenv("{$name}={$value}");
                }
            }
        }
    }
}
