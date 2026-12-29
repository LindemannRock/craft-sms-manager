<?php
/**
 * LindemannRock SMS Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\smsmanager\tests\Integration;

use Craft;
use craft\web\Request;
use craft\web\Response;
use lindemannrock\smsmanager\controllers\SmsLogsController;
use lindemannrock\smsmanager\records\SmsLogRecord;
use lindemannrock\smsmanager\SmsManager;
use lindemannrock\smsmanager\tests\TestCase;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

/**
 * @since 5.19.2
 */
final class SmsWorkbookTest extends TestCase
{
    public function testLogIdentifiersAndMessagesKeepTheirSpelling(): void
    {
        $this->actingAs(new \craft\elements\User(['admin' => true]));
        $log = new SmsLogRecord();
        $log->recipient = '+971501234567';
        $log->message = '=1+2';
        $log->providerMessageId = '1E5';
        $log->providerResponse = '12.00';
        $log->status = 'pending';
        self::assertTrue($log->save(false));
        try {
            $rows = $this->download(
                ['logIds' => json_encode([$log->id])],
                static fn() => (new SmsLogsController('sms-logs', SmsManager::$plugin))->actionExport(),
            );
            self::assertSame('+971501234567', $rows[1][1]);
            self::assertSame('=1+2', $rows[1][2]);
            self::assertSame('1E5', $rows[1][8]);
            self::assertSame('12.00', $rows[1][10]);
        } finally {
            $log->delete();
        }
    }

    private function download(array $params, callable $action): array
    {
        $app = Craft::$app;
        $request = $app->getRequest();
        $response = $app->getResponse();
        $post = new class() extends Request {
            public function getIsPost(): bool
            {
                return true;
            }
        };
        $post->setBodyParams($params + ['format' => 'xlsx', 'dateRange' => 'all']);
        try {
            $app->set('request', $post);
            $app->set('response', new Response());
            $bytes = $action()->content;
        } finally {
            $app->set('request', $request);
            $app->set('response', $response);
        }

        $path = $this->createTrackedTempDirectory('workbook-') . '/export.xlsx';
        self::assertSame(strlen($bytes), file_put_contents($path, $bytes));
        $book = (new Xlsx())->load($path);
        try {
            return $book->getActiveSheet()->toArray(null, false, false);
        } finally {
            $book->disconnectWorksheets();
        }
    }
}
