<?php

/*
 * This file is part of Stickiest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema) {
        $connection = $schema->getConnection();
        $prefix = $connection->getTablePrefix();
        $hasTagStickyColumn = $schema->hasColumn('discussions', 'is_tagSticky');

        $hasIndex1 = count($connection->select(
            "SHOW INDEX FROM `{$prefix}discussions` WHERE `Key_name` = '{$prefix}discussions_is_stickiest_last_posted_at_index'"
        )) > 0;

        $hasIndex2 = count($connection->select(
            "SHOW INDEX FROM `{$prefix}discussions` WHERE `Key_name` IN ('{$prefix}discussions_is_tagsticky_last_posted_at_index', '{$prefix}discussions_is_tag_sticky_last_posted_at_index')"
        )) > 0;

        $schema->table('discussions', function (Blueprint $table) use ($hasIndex1, $hasIndex2, $hasTagStickyColumn) {
            if (!$hasIndex1) {
                $table->index(['is_stickiest', 'last_posted_at']);
            }
            if ($hasTagStickyColumn && !$hasIndex2) {
                $table->index(['is_tagSticky', 'last_posted_at']);
            }
        });
    },

    'down' => function (Builder $schema) {
        $connection = $schema->getConnection();
        $prefix = $connection->getTablePrefix();

        $hasIndex1 = count($connection->select(
            "SHOW INDEX FROM `{$prefix}discussions` WHERE `Key_name` = '{$prefix}discussions_is_stickiest_last_posted_at_index'"
        )) > 0;

        $hasLegacyIndex2 = count($connection->select(
            "SHOW INDEX FROM `{$prefix}discussions` WHERE `Key_name` = '{$prefix}discussions_is_tagsticky_last_posted_at_index'"
        )) > 0;

        $hasSnakeIndex2 = count($connection->select(
            "SHOW INDEX FROM `{$prefix}discussions` WHERE `Key_name` = '{$prefix}discussions_is_tag_sticky_last_posted_at_index'"
        )) > 0;

        $schema->table('discussions', function (Blueprint $table) use ($hasIndex1, $hasLegacyIndex2, $hasSnakeIndex2, $prefix) {
            if ($hasIndex1) {
                $table->dropIndex(['is_stickiest', 'last_posted_at']);
            }
            if ($hasLegacyIndex2) {
                $table->dropIndex("{$prefix}discussions_is_tagsticky_last_posted_at_index");
            }
            if ($hasSnakeIndex2) {
                $table->dropIndex("{$prefix}discussions_is_tag_sticky_last_posted_at_index");
            }
        });
    },
];