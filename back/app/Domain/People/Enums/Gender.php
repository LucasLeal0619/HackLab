<?php

namespace App\Domain\People\Enums;

enum Gender: string
{
    case Female = 'FEMININO';
    case Male = 'MASCULINO';
    case NonBinary = 'NAO_BINARIO';
    case Other = 'OUTRO';
    case PreferNotToSay = 'PREFIRO_NAO_INFORMAR';
}
