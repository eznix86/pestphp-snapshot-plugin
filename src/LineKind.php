<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

enum LineKind
{
    case Shared;
    case Old;
    case New;
}
