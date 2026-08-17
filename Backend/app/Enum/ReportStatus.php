<?php

namespace App\Enum;

enum ReportStatus:string
{
    //PENDENTE, EM_ANALISE, PROCEDENTE, IMPROCEDENTE, ENCERRADA
    case Pending = 'Pending';
    case Analysis = 'Analysis';
    case APPROPRIATE = 'Appropriate';
    case UNFOUNDED = 'Unfounded';
    case CLOSED = 'Closed';
}
