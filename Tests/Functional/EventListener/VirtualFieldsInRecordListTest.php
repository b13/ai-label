<?php

declare(strict_types=1);

namespace B13\AiLabel\Tests\Functional\EventListener;

/*
 * This file is part of TYPO3 CMS-based extension "ai_label" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

// The list module offers every field from BackendUtility::getAllowedFieldsForTable()
// in "Show columns" and SELECTs the ticked ones. tx_ailabel_origin/tx_ailabel_reviewed
// have no database column, so they must never be in that list, or ticking one crashes
// the list module with "Unknown column 'tx_ailabel_origin' in 'field list'".
class VirtualFieldsInRecordListTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'filelist',
        'fluid_styled_content',
    ];

    protected array $testExtensionsToLoad = [
        'typo3conf/ext/ai_label',
    ];

    /** @return iterable<string, array{string}> */
    public static function applicableTablesDataProvider(): iterable
    {
        yield 'tt_content' => ['tt_content'];
        yield 'pages' => ['pages'];
        yield 'sys_file_metadata' => ['sys_file_metadata'];
    }

    #[Test]
    #[DataProvider('applicableTablesDataProvider')]
    public function virtualFieldsAreNeitherSelectableNorSelected(string $table): void
    {
        $fields = BackendUtility::getAllowedFieldsForTable($table, false);

        self::assertNotContains('tx_ailabel_origin', $fields);
        self::assertNotContains('tx_ailabel_reviewed', $fields);
        // The real JSON column stays a normal, selectable field.
        self::assertContains('tx_ailabel_metadata', $fields);
    }
}
