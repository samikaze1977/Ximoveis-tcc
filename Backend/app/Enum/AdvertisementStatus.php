<?php

namespace App\Enum;

enum AdvertisementStatus:string
{
    //RASCUNHO, PENDENTE, PUBLICADO, PAUSADO, REJEITADO, ENCERRADO
    case SKETCH = 'Sketch';
    case PENDING = 'Pending';
    case ACTIVE = 'Active';
    case PAUSED = 'Paused';
    case REJECTED = 'Rejected';
    case CLOSED = 'Closed';
}
