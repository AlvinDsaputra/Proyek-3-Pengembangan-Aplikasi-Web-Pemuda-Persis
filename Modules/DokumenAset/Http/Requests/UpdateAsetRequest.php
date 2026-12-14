<?php

namespace Modules\DokumenAset\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class UpdateAsetRequest extends StoreAsetRequest
{
    public function authorize(): bool
    {
        $aset = $this->route('aset');

        return $aset !== null && ($this->user()?->can('update', $aset) ?? false);
    }

    protected function uniqueInventoryNumber(): Unique
    {
        return Rule::unique('assets', 'inventory_number')
            ->ignore($this->route('aset')?->id);
    }
}
