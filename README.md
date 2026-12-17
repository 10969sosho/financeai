# FinanceAI

FinanceAI is a Flutter expense tracker with a Laravel API. You can log a purchase in Indonesian, correct the amount later, or scan a receipt.

## When should a chat message change the ledger?

A message can be incomplete, or it can refer to an earlier purchase. Those cases need different database writes.

| Example from the chat scenarios | Expected behavior |
| --- | --- |
| *tadi makan 25 ribu* (I spent Rp25,000 on a meal) | Create one food expense for Rp25,000. |
| *makan* (a meal) | Ask for the amount and leave the ledger untouched. |
| *tadi makan 25 ribu, bukan, 30 ribu* (actually Rp30,000) | Correct the referenced transaction. |
| Delete the conversation | Keep the transactions created in that conversation. |

## From message to database

The [Flutter chat screens](mobile/lib/screens/chat/) call [the API](API_REFERENCE.md). A pending response lets the client show that the message is still being processed. The [queue job](backend/app/Jobs/ProcessChatMessage.php) runs the [chat service](backend/app/Services/ChatService.php), which assembles context and records tool actions.

The [financial assistant](backend/app/Ai/Agents/FinancialAssistant.php) can call [transaction and reporting tools](backend/app/Ai/Tools/). The [update tool](backend/app/Ai/Tools/UpdateTransactionTool.php) looks up the transaction through the current user’s account and checks the amount before applying a correction.

The [chat scenarios](backend/tests/Feature/ChatTest.php) use simulated assistant responses to exercise application behavior, including provider failures and attempts to access another user’s session. Measuring how often a live model chooses the right action requires a separate evaluation.

For images, see [receipt extraction](backend/app/Services/ReceiptExtractionService.php). For spending summaries, see [reports](backend/app/Services/ReportService.php).
