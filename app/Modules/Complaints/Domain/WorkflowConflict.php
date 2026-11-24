<?php

namespace App\Modules\Complaints\Domain;

use DomainException;

final class WorkflowConflict extends DomainException
{
    public function __construct(
        string $message = 'Data pengaduan sudah berubah. Muat ulang untuk melihat tindakan yang tersedia.',
        public readonly string $field = 'workflow',
    ) {
        parent::__construct($message);
    }
}
