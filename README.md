# x-api-jetinno

**Compatibility hold:** v0.1.x was extracted from a prototype and does not implement the supplied Jetinno A5 interface specification correctly. Do not enable it against a Jetinno server or machine. A specification-aligned release and independent device verification are required. In particular, the prototype's amount units, timestamp, signature, callback fields and dispensing-result format differ from the supplied document.

## Install and configure

Install `3neti/x-api` and `3neti/x-api-jetinno` with Composer, and install a compatible x-change host adapter. The driver registers these endpoints only when `JETINNO_ENABLED=true`:

- `POST /jetinno/getQrCode`
- `POST /jetinno/productdone`
- `POST /jetinno/refund`

The host sets `JETINNO_USERNAME`, `JETINNO_API_KEY`, `JETINNO_ENVIRONMENT`, `JETINNO_ALLOWED_NOTIFY_HOSTS`, and `JETINNO_CONNECTION` for the incoming Jetinno integration. The host must configure the same named x-api connection with driver `jetinno`, `enabled => true`, callback `username`, `api_key`, and `allowed_notify_hosts`. Keep real credentials in the host's secret store. A named connection without its own callback credentials or allowed hosts fails rather than falling back to another connection.

For example, after publishing the x-api config, a host can add a named connection:

```php
'connections' => [
    'jetinno-test' => [
        'enabled' => (bool) env('JETINNO_ENABLED', false),
        'driver' => 'jetinno',
        'username' => env('JETINNO_USERNAME'),
        'api_key' => env('JETINNO_API_KEY'),
        'allowed_notify_hosts' => array_filter(explode(',', (string) env('JETINNO_ALLOWED_NOTIFY_HOSTS', ''))),
    ],
],
```

Set `JETINNO_CONNECTION=jetinno-test`. Run the x-api registry migrations and commission the merchant, machine, product, price and x-change partner client before accepting requests. The selected connection is saved on a sale. The x-change `x-change-machine-sales` worker delivers payment authorizations; configure and monitor that worker before testing callbacks.

## Payment and dispensing

A signed QR request produces a payable machine sale through the configured adapter. After verified collection, x-change queues the driver's signed authorization callback. A callback is not a dispensing result: Jetinno reports success or failure separately through `productdone`. The refund endpoint requests review; it does not itself complete a refund.

The A5 implementation uses integer centavos, the documented 14-digit request time, and the documented uppercase MD5 signature over required business fields. The QR response defaults to the documented 128-character limit. Set `JETINNO_MAX_QR_CONTENT_LENGTH=175` only for the cloud integration confirmed to accept that length; the driver rejects larger configured limits. This confirmation does not establish physical-device compatibility. The optional request `payType` is not signed, so the callback payment type is configured by the host with `JETINNO_QR_PAY_TYPE` (default `1001`). `JETINNO_TIMEZONE` defaults to `Asia/Manila` as an operational assumption; confirm the device's timestamp timezone with Jetinno before enabling it. Barcode payment is not implemented.

The A5 document requires globally unique alphanumeric order numbers. Hosts and device operators must ensure that property across machines and environments; the existing sale database does not yet enforce global uniqueness. The documented eight-second response limit and physical-device behavior still require commissioning tests. A refund-review request receives `FAIL` while review is pending; confirm Jetinno's retry and refund expectations before enabling the endpoint for a device.

Requests and retries must preserve their machine and order identifiers. If a callback times out, a retry may reach a machine that already received the first authorization. Confirm Jetinno's deduplication and acknowledgement rules with the vendor before allowing physical fulfillment. Do not use the fixtures as proof of vendor behavior.
