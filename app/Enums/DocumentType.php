<?php

declare(strict_types=1);

namespace App\Enums;

enum DocumentType: string
{
    case EPod = 'e_pod';
    case CmrNote = 'cmr_note';
    case CommercialInvoice = 'commercial_invoice';
    case DriverJobSheet = 'driver_job_sheet';
    case CustomsDeclaration = 'customs_declaration';
}
