<?php

namespace App\Enum;

enum MediaType:string
{
    case IMAGE = 'Image';
    case VIDEO = 'Video';
    /** Modelo para a visualização 3D do imóvel (.glb/.gltf). */
    case MODEL_3D = 'Model3D';
}
