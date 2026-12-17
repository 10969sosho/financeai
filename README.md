# FinanceAI

A Flutter app and Laravel API for tracking spending through chat and receipts.

If a message is ambiguous, the assistant asks a follow-up question before writing a transaction. A correction can update the original entry. Deleting the conversation leaves the transactions intact.

## Follow a message through the app

1. The [mobile client](mobile/) sends a message using the [API contract](API_REFERENCE.md).
2. The [chat service](backend/app/Services/ChatService.php) coordinates the conversation with the [financial assistant](backend/app/Ai/Agents/FinancialAssistant.php).
3. The [chat scenarios](backend/tests/Feature/ChatTest.php) show what gets written, how corrections work, and what the client receives while a background job is pending.

For image input, start with the [receipt extraction service](backend/app/Services/ReceiptExtractionService.php). For summaries, see the [report service](backend/app/Services/ReportService.php).
