# Orders, Notifications and Reports

All endpoints are under `/api` and need the header:

    Authorization: Bearer <sanctum token>
    Accept: application/json

## Order flow

1. Borrower creates an order (`POST /api/orders`). Status = `preparing`, payment = `unpaid`. Stock is checked but NOT decreased.
2. Owner sets status to `sent`. Stock decreases automatically.
3. Borrower (own order) or owner sets status to `received`.
4. Owner sets status to `returned`. Stock is restored.
5. Owner sets payment status (`unpaid` / `paid`) at any time.

Status changes follow this order only: preparing -> sent -> received -> returned.

## Endpoints

| Method | Path | Who | Description |
|---|---|---|---|
| GET | /api/orders | any user | Owner: all orders. Borrower: own orders (paginated) |
| POST | /api/orders | borrower | Create order (location, payment_info, items[book_id, quantity, return_date]) |
| GET | /api/orders/{id} | owner or order's borrower | Order details |
| PATCH | /api/orders/{id}/status | owner; borrower only for `received` on own order | Body: `status` |
| PATCH | /api/orders/{id}/payment | owner only | Body: `payment_status` |
| GET | /api/notifications | any user | Own notifications (paginated) |
| PATCH | /api/notifications/{id}/read | any user | Mark own notification as read |
| GET | /api/reports/borrowed-books?from=YYYY-MM-DD&to=YYYY-MM-DD | any user | Total books, books per day, top 5 books |
| GET | /api/reports/orders?from=YYYY-MM-DD&to=YYYY-MM-DD | any user | Orders count by status |

Reports: owner sees all data, borrower sees only own data.

## Notifications

- New order: all owners are notified (queued listener).
- Return reminders: sent once per order item, for items due within 3 days or overdue.

## Running background work

Queue worker (needed because QUEUE_CONNECTION=database):

    php artisan queue:work

Scheduler (runs the daily 09:00 reminders). In production add this cron entry:

    * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1

Locally:

    php artisan schedule:work

Manual run of reminders:

    php artisan app:send-return-reminders

## Tests

    php vendor/phpunit/phpunit/phpunit
