<?php

namespace ZohoPeople\Helpers;

use Illuminate\Support\Arr;

class Common
{
    static public function beautifulDataSectionWise(array $dataRecordByID)
    {
        $beautify = [];
        foreach ($dataRecordByID as $section => $values) {
            if ($section == "tabularSections") {
                $beautify = Arr::collapse([$beautify, [$section => $values]]);

            } elseif (is_array($values)) {
                $beautify = Arr::collapse([$beautify, $values]);
            } else {
                $beautify = Arr::collapse([$beautify, [$section => $values]]);
            }
        }
        return $beautify;
    }
}