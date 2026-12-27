# API

Base URL: `http://localhost:8080/api/v1`. Responses follow [JSON:API](https://jsonapi.org/). Limit: 60 requests per minute.

## Authentication

Create a token under **Settings → API tokens**, or with your password:

```bash
curl -X POST http://localhost:8080/api/v1/tokens \
  -d email=test@example.com -d password=password -d device_name=Phone
```

Send it with every request: `Authorization: Bearer <token>`. The email address must be verified. Tokens expire after one year.

## Endpoints

| Method | Path | Purpose |
|---|---|---|
| POST | `/tokens` | Create a token |
| DELETE | `/tokens/current` | Revoke the token in use |
| GET | `/receipts` | List. Filters: `q`, `status`, `category`, `from`, `to`, `sort` (`newest`, `purchased`, `price`), `page` |
| POST | `/receipts` | Upload a `file` (JPEG, PNG, WebP or PDF, up to 10MB) |
| GET | `/receipts/{id}` | One receipt |
| PUT | `/receipts/{id}` | Save the reviewed data |
| DELETE | `/receipts/{id}` | Delete with its files, warranties and claims |
| GET | `/warranties`, `/warranties/{id}` | Warranties, soonest expiry first |
| POST | `/warranties/{id}/claims` | Open a claim: `title`, `description`, `reference_number` |
| GET | `/claims`, `/claims/{id}` | Claims |
| PATCH | `/claims/{id}` | Update: `status`, `note`, `reference_number` |

Load related data with `include`, for example `/receipts/1?include=items,warranties`.

After an upload, repeat `GET /receipts/{id}` until `status` is no longer `pending_parse`.

## Saving a receipt

```json
{
  "store_name": "Best Buy",
  "price": 1228.99,
  "purchase_date": "2026-10-31",
  "items": [
    { "name": "Laptop", "category": "electronics", "price": 1199, "warranty_months": 24 },
    { "id": 7, "name": "Sleeve", "category": "other", "price": 29.99, "warranty_months": 0 }
  ]
}
```

Items with an `id` are updated, items without one are added, and items you leave out are removed.

- Categories: `electronics`, `appliances`, `furniture`, `clothing`, `tools`, `vehicles`, `other`
- Receipt statuses: `pending_parse`, `pending_review`, `confirmed`, `failed`
- Claim statuses: `open`, `submitted`, `in_repair`, `resolved`, `rejected`

## Errors

```json
{
  "errors": [
    {
      "status": "422",
      "title": "Unprocessable Content",
      "detail": "Please select a receipt to upload.",
      "source": { "pointer": "/file" }
    }
  ]
}
```
