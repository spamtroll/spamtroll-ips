<?php

declare(strict_types=1);

namespace IPS\spamtroll\setup\upg_10006;

/** This release updates quota notice copy and needs no data changes. */
class _Upgrade
{
    /** @param mixed $data */
    public function step1($data = null): bool
    {
        return true;
    }
}
