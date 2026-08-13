<?php

namespace App\Enum;

<<<<<<< HEAD
enum ReportStatus
{
    //
=======
enum ReportStatus:string
{
    //PENDENTE, EM_ANALISE, PROCEDENTE, IMPROCEDENTE, ENCERRADA
    case Pending = 'Pending';
    case Analysis = 'Analysis';
    case APPROPRIATE = 'Appropriate';
    case UNFOUNDED = 'Unfounded';
    case CLOSED = 'Closed';
>>>>>>> 86fae65189e41607a8c8d6cdd55eb2e887da6812
}
