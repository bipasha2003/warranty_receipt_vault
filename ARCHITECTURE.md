# Architecture

## Layers

```
Request -> Form Request (validation) -> Controller (thin) -> Service (business rules) -> Model
```

The web pages and the API use the same Form Requests, policies and services, so a rule only exists once.

| Service | Responsibility |
|---|---|
| `ReceiptService` | Upload, thumbnails, search, applying AI results, saving, warranties |
| `ClaimService` | Claims, their timeline and documents |
| `DashboardService`, `ReportService` | Read-only numbers |
| `Ai\ReceiptParser` | Interface with one class per AI provider |
| `Ai\ReceiptDataNormalizer` | Cleans AI output before it reaches the database |

## Data model

```
users 1-n receipts 1-n receipt_items 1-1 warranties 1-n warranty_claims 1-n claim_events
                                                                        1-n claim_documents
```

- A receipt holds several items. Each item with a warranty period has its own warranty.
- A warranty has no status column. Its state is calculated from `expires_at`, so it can never be out of date. A warranty is valid through its last day.
- An item with claims can't lose its warranty, because that would delete the claim history.

## Receipt flow

1. The upload is stored on a private disk and the receipt becomes `pending_parse` (`pending_review` without an AI key).
2. `ParseReceiptJob` sends the file to the AI. Temporary errors are retried, permanent ones (such as a wrong key) are not.
3. The answer follows a fixed JSON schema and is then normalised, because AI output is untrusted input.
4. The result is stored only if the receipt is still `pending_parse`, checked under a row lock. A slow AI answer can't overwrite what the user saved.
5. The review page polls for the result and highlights fields below the confidence threshold.
6. Saving sets `confirmed` and creates or updates the warranties.

## Reminders

`warranties:check-expiring` runs daily at 08:00 in the `scheduler` container. It sends only the most urgent reminder that is due and marks the wider ones as sent. Notifications go through the `reminders` queue. Changing the expiry date resets them.

## Security

- Policies check ownership of every receipt, warranty and claim.
- Files are never public. Controllers stream them after the policy check.
- Uploads are validated by content and limited per user, since each one costs an AI call.
- CSV cells that look like formulas are exported as text.
- API tokens are stored hashed, shown once, and expire after a year.
