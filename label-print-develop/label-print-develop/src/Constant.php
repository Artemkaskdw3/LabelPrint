<?php

namespace App;

class Constant
{
    const MODEL_ZEBRA = 'zebra';
    const MODEL_ATOL = 'atol';
    const ZEBRA_ORIENTATION_COMMAND = 'orientation-requested';
    const ATOLL_ORIENTATION_COMMAND = 'orientation';
    const ZEBRA_ORIENTATION_PORTRAIT = 4;
    const ZEBRA_ORIENTATION_LANDSCAPE = 1;
    const ATOLL_ORIENTATION_PORTRAIT = 2;
    const ATOLL_ORIENTATION_LANDSCAPE = 3;

    public static function getModels(): array
    {
        return
            [
                self::MODEL_ZEBRA,
                self::MODEL_ATOL,
            ];
    }
}