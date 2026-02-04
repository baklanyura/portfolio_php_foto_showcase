# Code Portfolio — portfolio_php_foto

This folder contains selected code samples highlighting practical backend/business logic: models, services, repositories, integrations, and background jobs.

## Contents

### Repositories
- `snippets/app/Repositories/AdminOrdersHistoryRepository.php`
- `snippets/app/Repositories/BalanceHistoryRepository.php`
- `snippets/app/Repositories/OrdersFunctionsRepository.php`
- `snippets/app/Repositories/LocalisationRepository.php`

### Services
- `snippets/app/Services/SalaryReportService.php`
- `snippets/app/Services/DoneOrdersService.php`
- `snippets/app/Services/OrderFinancesService.php`
- `snippets/app/Http/Controllers/RetoucherActionsService.php`
- `snippets/app/Services/AdminOrdersHistoryService.php`
- `snippets/app/Services/DynamicLinkService.php`
- `snippets/app/Services/CheckOrderInWorkService.php`

### Controllers
- `snippets/app/Http/Controllers/RatingController.php`
- `snippets/app/Http/Controllers/SalaryReportController.php`
- `snippets/app/Http/Controllers/ClientsContoller.php`
- `snippets/app/Http/Controllers/BasicOrderController.php`
- `snippets/app/Http/Controllers/OrderPhotoMetaController.php`
- `snippets/app/Http/Controllers/CheckOrderInWorkController.php`

### Models
- `snippets/app/Models/Order.php`
- `snippets/app/Models/OrdersLog.php`
- `snippets/app/Models/DoneOrders.php`
- `snippets/app/Models/googleTransactions.php`
- `snippets/app/Models/AppOrder.php`
- `snippets/app/Models/OrdersDone.php`

### Jobs & Queues
- `snippets/app/Jobs/SendClientProblem.php`
- `snippets/app/Jobs/SendNewPassword.php`
- `snippets/app/Jobs/SendNotificationDoneAdmin.php`

### Middleware
- `snippets/app/Http/Middleware/EnsurePostIsAdmin.php`

### Authorization
- `snippets/app/Policies/UserPolicy.php`

### Other
- `snippets/app/Console/Commands/OrderMoveToArchive.php`
- `snippets/app/JsonApi/V1/Users/Validators.php`
- `snippets/app/Exceptions/ErrorCodes.php`
- `snippets/app/Console/Commands/OrderDoneAll.php`
- `snippets/app/Console/Commands/orderDoneImport.php`
- `snippets/app/Console/Commands/orderDoneRemove.php`

---

Additional context: see `overview.md`.
Domain reference: see `domain.md`.
