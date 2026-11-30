<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;

class ContainerItemsImport implements ToArray
{
    /**
     * @param  array<int, array<int, mixed>>  $array
     */
    public function array(array $array): void
    {
        // Baris dibaca langsung oleh ImportContainerItemsAction.
    }
}
