<?php

namespace Leazycms\Web\Support\Backup;

use RuntimeException;

/** Proses backup atau pemulihan lain sedang memegang giliran. */
class BackupBusy extends RuntimeException
{
}
