<?php

use Flarum\Database\Migration;

// null = use the global huseyinfiliz-awards.votes_per_category setting.
return Migration::addColumns('award_categories', [
    'votes_limit' => ['integer', 'unsigned' => true, 'nullable' => true, 'after' => 'allow_other'],
]);
