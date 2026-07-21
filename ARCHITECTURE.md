# Architecture

This document explains the structural decisions behind Receipt Vault and the reasoning for each layer.

## Why a Service Layer?

Laravel's default tutorials put business logic directly in controllers. That works for small apps, but it creates problems at scale:

- Controllers become bloated and hard to test.
- Business rules get duplicated when the same logic is needed in a web route, an API endpoint, and a queued job.
- External service calls (AI APIs, payment processors) become tightly coupled to HTTP handling.

Receipt Vault uses a **Service Layer** to separate concerns:

```
HTTP Request
    │
    ▼
┌──────────────┐     ┌──────────────────┐     ┌──────────────┐
│  Controller  │────▶│     Service      │────▶│    Model     │
│  (thin)      │     │  (business logic)│     │  (data/ORM)  │
└──────────────┘     └──────────────────┘     └──────────────┘
    │                        │
    ▼                        ▼
Form Request            External APIs
(validation)            (via dedicated services)
```

**Controllers** do exactly three things: accept a request, call a service, return a response.
**Services** contain all business logic and orchestration.
**Models** are data containers with relationships and scopes — no business logic.

## Directory Structure

```
app/
├── Http/
│   ├── Controllers/           # Thin controllers — delegate to services
│   │   ├── Auth/              # Registration, login, passkey, verification
│   │   ├── ReceiptController  # Upload, list, show, confirm parsed data
│   │   ├── WarrantyController # Warranty list, detail, manual create
│   │   └── DashboardController
│   ├── Requests/              # Form Request classes for validation
│   └── Resources/             # JSON:API resource transformers
├── Services/
│   ├── ReceiptService         # Upload orchestration, storage, thumbnail generation
│   ├── AiParsingService       # Wraps AI SDK — isolated, mockable, swappable
│   ├── WarrantyService        # Expiry calculation, status checks
│   └── NotificationService    # Queues reminder jobs at appropriate intervals
├── Models/
│   ├── User
│   ├── Receipt
│   └── Warranty
├── Jobs/
│   └── SendWarrantyReminder   # Queued job — runs on the "reminders" queue
├── Policies/
│   ├── ReceiptPolicy          # Users can only access their own receipts
│   └── WarrantyPolicy         # Users can only access their own warranties
└── Actions/ (optional)
    └── ParseReceiptAction     # Single-purpose invokable class
```

## Request Lifecycle: Receipt Upload + AI Parsing

This is the most complex flow in the application. Here's how a receipt moves from upload to confirmed warranty:

```
1. User uploads receipt image
   │
   ▼
2. StoreReceiptRequest (Form Request)
   - Validates: file type, max size, required fields
   │
   ▼
3. ReceiptController@store
   - Calls ReceiptService->upload()
   │
   ▼
4. ReceiptService->upload()
   - Stores original image via Storage facade
   - Generates compressed thumbnail (Laravel image processing)
   - Creates Receipt model (status: "pending_parse")
   - Dispatches AI parsing (sync or async depending on config)
   │
   ▼
5. AiParsingService->parseReceipt(Receipt $receipt)
   - Sends image to AI SDK
   - Receives structured JSON: { store, item, price, date, warranty_months }
   - Saves parsed data to Receipt (status: "pending_review")
   │
   ▼
6. User reviews extracted data on confirmation screen
   - Can edit any field before confirming
   │
   ▼
7. ReceiptController@confirm
   - Calls ReceiptService->confirm()
   │
   ▼
8. ReceiptService->confirm()
   - Updates Receipt (status: "confirmed")
   - Calls WarrantyService->createFromReceipt()
   │
   ▼
9. WarrantyService->createFromReceipt(Receipt $receipt)
   - Calculates expiry date from purchase date + warranty duration
   - Creates Warranty model
   - Calls NotificationService->scheduleReminders()
   │
   ▼
10. NotificationService->scheduleReminders(Warranty $warranty)
    - Queues SendWarrantyReminder jobs at 30, 7, and 1 days before expiry
    - Jobs are routed to the "reminders" queue
```

## Why AiParsingService Is Isolated

The AI parsing service is deliberately separated from ReceiptService for several reasons:

1. **Testability** — In tests, we mock `AiParsingService` to return known JSON without making real API calls. This makes the test suite fast and deterministic.
2. **Swappability** — If we switch AI providers (OpenAI → Anthropic → local model), only one class changes.
3. **Rate limiting / error handling** — Retry logic and rate limit handling live in one place, not scattered across controllers.

## Authorization: Policies

Every model that belongs to a user has a corresponding Policy class. The policy ensures:

- A user can only view/edit/delete their own receipts and warranties.
- Policies are registered in `AuthServiceProvider` and checked automatically via `$this->authorize()` in controllers or `can` middleware on routes.

## Queue Architecture

The queue worker runs as a separate Docker container, processing jobs from two queues:

- `reminders` — Warranty expiry reminder emails (dedicated queue so reminder processing doesn't block other jobs)
- `default` — Everything else

Jobs are dispatched to specific queues using Laravel's `onQueue()` method:

```php
SendWarrantyReminder::dispatch($warranty)
    ->onQueue('reminders')
    ->delay($reminderDate);
```

## Database Design

```
users
├── id, name, email, password, email_verified_at, timestamps

receipts
├── id, user_id (FK), image_path, thumbnail_path
├── store_name, item_name, price, purchase_date
├── warranty_months, raw_ai_response (JSON)
├── status (enum: pending_parse, pending_review, confirmed, failed)
├── timestamps

warranties
├── id, user_id (FK), receipt_id (FK, nullable)
├── item_name, purchase_date, expiry_date
├── reminder_30_sent, reminder_7_sent, reminder_1_sent (booleans)
├── timestamps
```
