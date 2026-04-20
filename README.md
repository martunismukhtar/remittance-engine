# 💸 Remittance Engine

High-performance cross-border remittance system built with Laravel.

This project simulates a real-world money transfer system (e.g., MYR → IDR) with focus on **accuracy, reliability, and financial consistency**.

---

## 🚀 Key Features

* 💱 Multi-currency transfer (MYR, IDR, USD, etc.)
* 📊 Real-time FX rate integration with fallback mechanism
* 📒 Double-entry ledger system (financial-grade consistency)
* 🔁 Idempotent transaction handling (prevents duplicate transfers)
* 📬 Asynchronous processing using queue
* 🧾 Transaction audit logging
* ⚡ Designed for scalability and high availability

---

## 🧠 Architecture Overview

* RESTful API (Laravel)
* PostgreSQL
* Redis (queue & caching)
* External FX Rate Provider
* Background workers for async processing

---

## 🔄 Transfer Flow (Example: MYR → IDR)

1. User initiates transfer:

   ```
   POST /api/transfer/MYR/IDR/100
   ```

2. System validation:

   * Balance check
   * Currency validation
   * Idempotency key validation

3. Fetch FX rate:

   * Primary: External API
   * Fallback: Cached rate in database

4. Conversion:

   ```
   100 MYR → 330,000 IDR (example)
   ```

5. Persist transaction:

   * transactions
   * ledger_entries (debit & credit)
   * fx_rates snapshot
   * audit_logs

6. Dispatch async job:

   * Process transfer settlement
   * Update transaction status
   * Trigger notification (optional)

---

## 🗄️ Database Design (Simplified)

### users

* id
* name
* balance
* currency

### transactions

* id
* reference_no
* sender_id
* receiver_id
* source_currency
* target_currency
* amount
* converted_amount
* status

### ledger_entries

* id
* transaction_id
* type (debit / credit)
* amount
* currency

### fx_rates

* id
* base_currency
* target_currency
* rate
* source (api/cache)
* created_at

### idempotency_keys

* id
* key
* request_hash
* response

### audit_logs

* id
* action
* payload
* created_at

---

## ⚙️ Tech Stack

* Laravel 10
* PostgreSQL / MySQL
* Redis (Queue & Cache)
* REST API

---

## 🧪 Running the Project

```bash id="a1b2c"
git clone https://github.com/your-username/remittance-engine
cd remittance-engine

composer install
cp .env.example .env
php artisan key:generate

php artisan migrate
php artisan serve
```

---

## 🔐 Idempotency Handling

To ensure safe retries and prevent duplicate transactions:

* Client must send:

  ```
  Idempotency-Key: <unique-key>
  ```

* System stores:

  * Request hash
  * Response

* Same request → same response returned

---

## 🔁 Failure Handling Strategy

* Retry with exponential backoff
* Circuit breaker for external FX API
* Fallback to last known exchange rate
* Dead-letter queue for failed jobs

---

## 📈 Scalability Strategy

* Stateless API design
* Queue-based processing
* Horizontal scaling ready
* Optimized database indexing
* Read/write separation ready

---

## 📊 Observability

* Structured logging
* Audit trail for transactions
* Metrics integration ready
* Error monitoring hooks

---

## 📌 Future Improvements

* Webhook delivery system
* Fraud detection module
* Multi-tenant architecture
* Real-time notification (WebSocket)
* Admin dashboard

---

## 👨‍💻 Author

Backend-focused project demonstrating:

* Financial transaction system design
* Data consistency & reliability patterns
* Scalable API architecture

---

## ⚠️ Disclaimer

This project is for educational and portfolio purposes only.
Not intended for real financial transactions.
