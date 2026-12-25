# Troubleshooting

Common issues and how to resolve them. For failed sends, check **SMS Manager → Logs → SMS** for a safe failure category, optional HTTP status, and correlation reference. **SMS Manager → Logs → System** carries the matching reference without storing the full recipient or message. See [Logging](logging.md) for log levels, files, and access permissions.

## Why did Excel drop the plus sign from a recipient?

Older exports could turn a phone number into a number cell. Check the original recipient in **Logs → SMS**. Update the plugin and its LindemannRock Base dependency together, then download a fresh Excel file. Older workbooks cannot recover the original text. If Excel export rejects a value it cannot preserve, use JSON if enabled.

## Why are some labels still in English after I select Bokmål?

Check that your account **Language** is Norwegian Bokmål. Changing the formatting locale alone leaves the interface language unchanged. If you use custom translations, check the [Bokmål override path](translations.md) for this plugin. Shared controls use `translations/nb/lindemannrock-base.php`.

## Messages aren't sending

Work through these in order:

1. **Provider enabled?** **SMS Manager → Providers** — the provider must be enabled. A disabled provider returns a "Provider is disabled" error.
2. **Sender ID enabled?** **SMS Manager → Sender IDs** — the sender must be enabled too.
3. **Credentials correct?** Re-check the provider's API key (MPP-SMS) or Account SID and Auth Token (Twilio). If you used an environment variable, confirm it's set.
4. **Check the SMS log.** Match the provider, category, status, and correlation reference to the failed attempt.
5. **Check system logs.** **SMS Manager → Logs → System** carries the same failure reference plus an irreversible recipient reference.
6. **Check the provider dashboard.** Raw gateway error text is deliberately not copied into Craft because it can contain credentials, request URLs, or message data. Use the time and correlation details to compare the attempt with the provider's own dashboard.

## Provider account or transport hold

Check the providers list’s **Transport** column before attempting another send. Enabled/Disabled is a separate setting; enabling a provider does not release its holds. Open the provider for the affected account and recovery time. **Available** means no active hold, not a successful connection test. **Not configured** means a custom provider has not adopted shared protection.

For MPP, `account-unavailable` means the gateway reported an inactive account; verify its state and funding with MPP, then use the confirmed **Release hold** action. `ip-blocked` affects every MPP credential in this installation. Wait for the shown recovery time or obtain provider confirmation before an administrator releases it early.

For Twilio, authentication/inactive-account errors require manual account release. HTTP 429 creates a 60-second account hold; HTTP 5xx creates a 60-second hold across Twilio accounts. These holds are independent of MPP. See [Twilio protection](../feature-tour/provider-twilio.md#transport-protection).

A hold can remain even if SMS logs or analytics are disabled. Suppressed calls are not delivery attempts and do not inflate either record set. `guard-busy` means another request owns admission. `guard-unavailable` means admission storage or locking could not be used; confirm the upgrade tables and provider-type columns exist, all hosts share the primary writer, and the caller is outside an uncommitted database transaction. Do not clear cache or retry failed jobs as a remedy.

A **Safety hold** has no automatic expiry. It may have been deliberately installed during setup or left by an interrupted request; it does not mean a request is currently running. Stop all sending processes and reconcile any possible delivery before release. The release action sends nothing and never restarts work. See [Transport Status and recovery](../feature-tour/providers.md#transport-status-and-recovery) for the full operator procedure.

Existing pre-release installations need the separately reviewed database upgrade before this code is enabled. Keep producers and workers stopped during schema/code cutover; do not run mixed old/new senders. The schema version remains 1.0.0, so Craft does not automatically apply this addition to an existing installation.

## "No provider configured" or "No sender ID configured"

A send that relies on the default provider or sender failed to resolve one. This is intentional fail-loud behavior — SMS Manager won't silently substitute a different provider or sender.

- Set a **Default Provider** and **Default Sender ID** under **SMS Manager → Settings → General**.
- If a default *is* set, confirm the configured handle resolves to an **enabled** record. A typo, a deleted record, or a disabled one all cause this error.

## Arabic messages display incorrectly

- Pass `'ar'` as the language when sending so language-aware providers receive the correct metadata.
- SMS Manager's analytics and Test SMS calculator classify the message content itself as GSM-7 or UCS-2; changing only the language does not change that classification.
- MPP-SMS still uses the language for its existing gateway-specific wire parameter and UCS-2 conversion. Twilio determines its own transport encoding from the submitted content.
- Confirm the recipient's device supports Arabic SMS.

## Analytics isn't tracking

- Check **`enableAnalytics`** is on under **SMS Manager → Settings → Analytics**.
- Analytics is only recorded for messages sent through the service — direct gateway calls outside SMS Manager won't appear.

## A recipient number is rejected

If the provider has an **Allowed countries** list, numbers outside it are rejected at send time with the `invalid-recipient` category. Either add the country to the provider, or send through a provider that allows it. MPP-SMS also validates number length for the supported GCC/MENA countries.

## Scheduled cleanup jobs are missing

SMS Manager schedules daily cleanup jobs for analytics and SMS logs. If one isn't running:

- Confirm the queue worker is running.
- Visit any Control Panel page to let SMS Manager bootstrap the initial cleanup jobs.
- Check `analyticsRetention` is greater than `0` for analytics cleanup.
- Check `smsLogsRetention` is greater than `0` for logs cleanup.
- Check `enableAnalytics` / `enableSmsLogs` is on for the relevant job.

Each cleanup family is independent. Saving settings or handling a normal web request reconciles the analytics and log schedules independently; console and migration bootstrap do not create or cancel cleanup rows. Disabling a family or setting its retention to `0` cancels future recurring cleanup for that family.

If a cleanup occurrence is already holding one family's scheduling lock, bootstrap skips that family immediately, emits an `sms-manager` debug diagnostic, and still attempts the other family. It does not inspect or change the busy family's queue rows. A later normal web request retries the skipped reconciliation, including cancellation for a family that has since been disabled. These diagnostics require Craft’s `devMode` and debug logging; expected contention does not produce a warning.

During bootstrap, SMS Manager recognizes its earlier recurring cleanup rows, keeps the earliest healthy row, and removes only true duplicates from the same family. Failed rows do not block recovery, and unrelated or one-shot queue jobs are left alone. If duplicates keep returning after a deployment, confirm all web workers are running the same plugin version and old queue workers have been restarted.

On a queue backend that limits individual delays, a daily schedule may appear as a sequence of bounded handoff jobs before the final cleanup job. Those intermediate handoffs do not delete analytics or logs. Native and other queue backends keep the full delay. This behavior is backend portability support; it does not indicate that a particular hosted environment has been validated.

Craft stores queue job descriptions when rows are queued, so date/time format changes apply to newly queued rows. Existing delayed rows keep their old label until they run or are requeued. Queue labels stay compact: numeric months render numerically, while short and long month settings both render as short month names.

## Saving settings shows a validation error

Numeric settings (analytics limit, logs limit, retention periods, items per page) must be whole numbers within their allowed range. An invalid value keeps you on the same page with the error shown inline.

When a setting is overridden in `config/sms-manager.php`, the Control Panel field is skipped on save — change the config file value instead.

## Provider failure categories

| Category | What to check |
|----------|---------------|
| `configuration` | Required credentials are missing from the provider settings or environment |
| `endpoint-policy` | The configured endpoint conflicts with the outbound request security policy |
| `invalid-recipient` | Recipient format, length, or Allowed Countries settings |
| `transport` | Connectivity, timeout, DNS, TLS, and provider availability |
| `http` | The HTTP status, credentials, account state, and provider dashboard |
| `provider` / `provider-response` | The custom or built-in provider rejected the request; check its dashboard |
| `provider-exception` | Provider code failed outside a recognized transport exception; check plugin compatibility and the provider implementation |
| `malformed-response` | The gateway returned an empty or unusable success response |

Every provider failure includes a correlation reference. Include it, along with the provider, category, status, and approximate time, in support requests. Do not paste API keys, authorization headers, request URLs, recipients, or message text into tickets.
