# FinanceAI

FinanceAI is a Flutter expense tracker with a Laravel API. You can log a purchase in Indonesian, correct the amount later, or scan a receipt.

## Automated checks

Backend tests use SQLite and simulated assistant responses. The mobile job analyzes the Flutter client and checks the signed-out login form. See the [workflow](.github/workflows/quality.yml) for the commands.

## When should a chat message change the ledger?

A message can be incomplete, or it can refer to an earlier purchase. Those cases need different database writes.

| Example from the chat scenarios | Expected behavior |
| --- | --- |
| *tadi makan 25 ribu* (I spent Rp25,000 on a meal) | Create one food expense for Rp25,000. |
| *makan* (a meal) | Ask for the amount and leave the ledger untouched. |
| *tadi makan 25 ribu, bukan, 30 ribu* (actually Rp30,000) | Correct the referenced transaction. |
| Delete the conversation | Keep the transactions created in that conversation. |

## From message to database

The [Flutter client](mobile/lib/screens/chat/) posts a message to [the API](API_REFERENCE.md). The [chat service](backend/app/Services/ChatService.php) saves the user’s text and a pending reply, then calls the model within the same request. The [controller](backend/app/Http/Controllers/Api/V1/ChatController.php) reloads the reply before returning it. Model latency therefore affects the time the user waits for a response.

A successful reply lists tool actions in `message.metadata.actions`. The top-level `data.transactions` array stays empty even when a tool writes to the ledger.

The [financial assistant](backend/app/Ai/Agents/FinancialAssistant.php) can call [transaction and reporting tools](backend/app/Ai/Tools/). The [update tool](backend/app/Ai/Tools/UpdateTransactionTool.php) looks up the transaction through the current user’s account and checks the amount before applying a correction.

The [chat scenarios](backend/tests/Feature/ChatTest.php) use simulated assistant responses to exercise application behavior, including provider failures and attempts to access another user’s session. Measuring how often a live model chooses the right action requires a separate evaluation.

For images, see [receipt extraction](backend/app/Services/ReceiptExtractionService.php). For spending summaries, see [reports](backend/app/Services/ReportService.php).

## Local setup

Start from a fresh clone with PHP 8.5 and Composer. Use an isolated development database.

```sh
cd backend
cp .env.example .env
composer install
php artisan key:generate
```

Keep the SQLite default. Live chat requires a local `OPENROUTER_API_KEY` and access to the model configured in ChatService. Use fictional expenses.

```sh
touch database/database.sqlite
php artisan migrate
php artisan serve --host=127.0.0.1
```

For the Flutter client, run `flutter pub get` in `mobile/` and set the API address explicitly. For a desktop browser, use `flutter run -d chrome --dart-define=API_BASE_URL=http://127.0.0.1:8000/api/v1`. On a physical device, use a reachable development host. Omitting the override selects the hosted API.
