<?php

/*
|--------------------------------------------------------------------------
| OrderCenter Module Notes
|--------------------------------------------------------------------------
|
| This file is intentionally PHP-compatible so it can live safely in the
| backend tree without affecting autoloading. It documents the OrderCenter
| skeleton introduced by C37.
|
| Responsibilities:
| - own formal order aggregate and item/renewal read-write skeletons
| - keep write orchestration in OrderApplicationService
| - keep read side in OrderQueryService
| - reserve all state changes through OrderStateMachine
| - reserve event append-only recording through OrderEventRecorder
|
| Explicit non-goals for this skeleton:
| - no legacy Client.php / Indent.php logic copy-forward
| - no fat controller aggregation
| - no direct payment/device/billing implementation here yet
|
*/
