<?php

namespace App\Actions;

class CheckSmartCartTagFound
{
    public function __construct() {}

    public function execute(string $tagsString): bool
    {

        $tags = array_map('trim', explode(',', $tagsString));
        $smartTagFound = false;

        foreach ($tags as $tag) {
            if ($tag == 'smart_cart' || $tag == 'reserve_cart') {
                $smartTagFound = true;
                break;
            }
        }
        \info('The smart cart tag found', [$smartTagFound]);

        return $smartTagFound;
    }
}
