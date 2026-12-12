<?php

namespace Modules\SuratKeluar\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Modules\SuratKeluar\Models\HijriMonth;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterTemplate;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\LetterVariable;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Modules\SuratKeluar\Policies\LetterMasterPolicy;
use Modules\SuratKeluar\Policies\OutgoingLetterPolicy;

class SuratKeluarServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void {
        Gate::policy(LetterType::class, LetterMasterPolicy::class);
        Gate::policy(LetterDestinationCode::class, LetterMasterPolicy::class);
        Gate::policy(LetterTemplate::class, LetterMasterPolicy::class);
        Gate::policy(LetterVariable::class, LetterMasterPolicy::class);
        Gate::policy(HijriMonth::class, LetterMasterPolicy::class);
        Gate::policy(OutgoingLetter::class, OutgoingLetterPolicy::class);
    }
    
    
}