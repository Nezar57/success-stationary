# Success Stationary

A full-stack store for university students in Malaysia. Students can filter supplies by course and education level, compare a study bundle with its individual items, and redeem points at checkout. Administrators manage stock and track orders through delivery.

**PHP 8 · MySQL / MariaDB · PDO · JavaScript · CSS**

## How checkout works

The same calculator can appear in a bundle and on its own. Both purchases draw from the same inventory. The [checkout handler](order_handler.php) reads stock under row locks, checks the customer's points balance, and writes the order and inventory changes in a database transaction. If a check fails, the transaction rolls back.

```mermaid
flowchart LR
    A[Product catalog] --> C[Session cart]
    B[Study bundles] --> C
    C --> D{Stock and points available?}
    D -->|Yes| E[Save order and update stock]
    D -->|No| F[Roll back]
    E --> G[Track delivery]
```

## Explore the code

| Area | Implementation |
| --- | --- |
| [Catalog](index.php) | Search, combined filters, price sorting and product ratings |
| [Study bundles](bundles.php) | Component quantities and price comparisons |
| [Cart and sessions](app/helpers.php) | Shared cart calculations, access checks and form tokens |
| [Order management](admin/orders.php) | Staff controls for order fulfillment |
| [Database](database/demo.sql) | Six tables, 30 products, six bundles and two sample accounts |

## Run locally

Use XAMPP with Apache and MariaDB, or PHP 8.2+ with PDO MySQL and a local database server.

1. Clone the project and enter its directory.

   ```sh
   git clone https://github.com/Nezar57/success-stationary.git
   cd success-stationary
   ```

2. Import [database/demo.sql](database/demo.sql) once through phpMyAdmin's **Import** tab at the server level. The script creates a new database named `success_stationary_demo`.
3. Check the connection settings in [app/database.php](app/database.php). The defaults use the local XAMPP account. Keep private credentials out of Git.
4. Run `php -S 127.0.0.1:8080` and open [the storefront](http://127.0.0.1:8080/). With XAMPP, you can instead clone into `htdocs` and visit [the Apache URL](http://localhost/success-stationary/).

## Try both roles

Both demo accounts use `DemoStore2026!`. Use fictional details throughout. Payments are simulated and the sample accounts are intended for local use only.

1. Sign in as `student@example.test`. Open **Bundles**, add the Engineering Student Bundle and apply loyalty points. Each 10 points takes RM 1 off the order.
2. Complete the simulated checkout and note the order number.
3. Sign in as `admin@example.test`. Locate the order and update its shipping status.
4. Return to the student account to check the delivery timeline.
