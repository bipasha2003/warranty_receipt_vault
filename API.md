# API Documentation

All API endpoints follow the [JSON:API specification](https://jsonapi.org/) and return responses with `Content-Type: application/vnd.api+json`.

> **Note:** This document will be updated as each module is built. Endpoints marked with 🔒 require authentication.

## Base URL

```
http://localhost:8080/api
```

## Authentication

_To be documented after Auth module is built._

## Receipts

_To be documented after Receipt Upload module is built._

## Warranties

_To be documented after Warranty Tracking module is built._

## Dashboard

_To be documented after Dashboard module is built._

---

## Response Format

All responses follow JSON:API structure:

```json
{
  "data": {
    "type": "receipts",
    "id": "1",
    "attributes": {
      "store_name": "Best Buy",
      "item_name": "Wireless Headphones",
      "price": "79.99",
      "purchase_date": "2026-07-15",
      "status": "confirmed"
    },
    "relationships": {
      "warranty": {
        "data": { "type": "warranties", "id": "1" }
      }
    }
  },
  "included": []
}
```

## Error Format

```json
{
  "errors": [
    {
      "status": "422",
      "title": "Validation Error",
      "detail": "The image field is required.",
      "source": { "pointer": "/data/attributes/image" }
    }
  ]
}
```
