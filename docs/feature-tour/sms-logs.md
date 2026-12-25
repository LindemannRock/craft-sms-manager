# SMS logs

SMS logs are the governed per-message record of everything SMS Manager has sent — who it went to, what it said, and whether it succeeded. Successful sends can include the provider's response. Failed sends keep safe diagnostic metadata instead of raw gateway or transport text that could expose message data or credentials.

## What you'll use it for

- Confirming a specific message was sent
- Diagnosing a failure from its category, HTTP status when available, and correlation reference
- Searching for messages to a recipient or containing some text
- Exporting a delivery history for reporting or audit
- Tracing which plugin or feature triggered a message

## Viewing logs

Go to **SMS Manager → Logs → SMS**. Each row shows the date, recipient, message, language, provider, sender ID, status, and source. Expand a row to see the full message, the provider message ID and response for a successful send, or sanitized failure metadata for a failed send.

![SMS logs](../images/sms-logs-index.webp)

## Statuses

| Status | Meaning |
|--------|---------|
| **Pending** | The log row was created but the provider hasn't returned a result yet |
| **Sent** | The provider accepted the message |
| **Failed** | The provider rejected the message or could not be reached — use the category/status/reference in the error for diagnosis and correlation |

## Filtering and searching

- **Status** — all, sent, failed, or pending
- **Provider** — a single provider
- **Language** — a single message language
- **Source** — all, direct (no source plugin), or a specific source plugin
- **Date range** — today, last 7 days, this month, all time, and more
- **Search** — matches the recipient, message text, or provider message ID

Sort by date, recipient, status, language, or provider. The list paginates at your configured `itemsPerPage`, and refreshes automatically if you've set a dashboard refresh interval.

## Exporting

Click **Export** to download logs as CSV, JSON, or Excel (whichever formats are enabled). The export honors your current date range, or — if you've selected specific rows — exports just those. Column headings and fallback values use the active Control Panel language. Columns: Date, Recipient, Message, Language, Status, Provider, Sender ID, Source, Message ID, Error, and Provider Response. Exporting requires the **Export SMS logs** permission.

Excel keeps recipients, sender IDs, messages, provider message IDs and response text as written. A phone number keeps its leading `+` and an ID like `1E5` stays searchable as `1E5`.

## Deleting logs

With the **Delete SMS logs** permission you can delete a single log, delete selected logs in bulk, or clear everything at once. To wipe all logs from the maintenance tools instead, use **Utilities → SMS Manager → Clear all SMS logs**.

## Retention

Logging is on by default (`enableSmsLogs`). When logging is enabled and `smsLogsRetention` is greater than `0`, SMS Manager maintains one daily log-cleanup schedule. Each run first removes logs older than the retention period. If `autoTrimSmsLogs` is enabled, it then removes the oldest remaining logs until the total is within `smsLogsLimit`.

Disabling SMS logs or setting retention to `0` cancels future recurring log cleanup. A retention value of `0` keeps existing logs indefinitely; the count limit is not applied by that recurring family while retention is `0`. On queue backends that limit individual delays, SMS Manager uses bounded handoffs to reach the same daily Craft-timezone target without running cleanup early. Native and other queue backends retain the complete delay. See [Configuration](../get-started/configuration.md#sms-logs).

> [!NOTE]
> Logs identify providers and sender IDs even after the underlying record is deleted, and for config-only providers and senders, because each message stores a snapshot of the provider and sender handle at send time.

Delivery logs intentionally retain the full recipient and message when `enableSmsLogs` is on. Access, export, retention, and deletion stay governed by the SMS-log permissions and settings. Plugin-level logs use an irreversible recipient reference and never include message content; turning delivery logs off prevents the governed per-message record from being created.

## Next steps

- [Analytics](analytics.md) — aggregated trends across all messages
- [Troubleshooting](../resources/troubleshooting.md) — common provider errors
