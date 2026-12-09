# Jetinno A5 integration kit

This collection lets Jetinno engineers exercise the machine-to-payment-server protocol. It does not configure a machine, receive the payment callback, or dispense a product. A successful simulated test does not establish physical machine compatibility.

## Set up

Import `jetinno-a5.postman_collection.json` and `jetinno-local.postman_environment.json` into Postman and select **Jetinno — integration template**. Set environment values locally:

- `base_url`: the agreed x-change host URL, without a trailing slash.
- `jetinno_username` and `jetinno_api_key`: the Jetinno connection credentials supplied securely by the operator. These are distinct from Partner API OAuth client credentials. Never share an environment containing real secrets.
- `device_no`, `product_id`, `product_name`, and `amount_minor`: a commissioned machine and product; amount is integer centavos, so ₱10 is `1000`.
- `notify_url`: Jetinno's commissioned HTTPS payment notification endpoint, allowed by the host. The callback receiver is not provided by this collection.
- `merchant_no`: optional. `utc_offset_minutes` defaults to 480; confirm the clock convention with Jetinno.

The operator must enable the driver and provision the named connection, merchant, machine, product, partner client, callback allowlist and machine-sales worker. The machine and product in a request must match that configuration. Barcode payment is outside this kit.

## Run one sale

Run requests individually; do not run the collection automatically. Requests can create a real payable sale or change its recorded outcome.

1. **Reject invalid signature** checks signature rejection. It does not create a sale.
2. **Request payment QR** creates a sale or retries the existing order. The collection creates `order_no` on first use and keeps it for retries. Read `data.qrCode` for machine-readable QR content. The **Visualize** tab can display it using the bundled QR renderer, without downloading a library at runtime. The raw QR content remains in the response. Pay only during an authorized live test.
3. After verified payment, x-change sends a signed payment authorization to `notify_url`. Inspect and acknowledge it on Jetinno's receiver. A callback confirms payment authorization, not successful dispensing.
4. Once the actual outcome is known, send **Dispensing succeeded** or **Dispensing failed**, not both. These require the existing `order_no`. **Request refund review** requests review; it does not itself refund payment.

A timeout is not proof that a request failed. Keep the original order number and check the existing sale before retrying; never create a replacement order merely because a response was lost. To start a separate sale, clear `order_no` in both environment and collection variables. Confirm callback acknowledgement, retries and duplicate handling with Jetinno before operating a physical machine.

Requests use the protocol's uppercase MD5 signature via Postman's built-in CryptoJS. This is protocol compatibility, not a general recommendation for new authentication designs. The exact QR length profile, timezone, callback expectations and real-device behavior require joint verification with Jetinno.

## Offline checks

Run `node tests/postman-collection.test.cjs` from the package root. This exercises request construction and signatures using fixtures; it does not run Postman, call an endpoint, verify payment, or test a machine.

The collection bundles qrcode-generator 1.4.4, copyright © 2009 Kazuhiko Arase, under the MIT license. See `QR-CODE-LICENSE.txt`.
